<?php

namespace App\Http\Controllers;

use App\Models\Plot;
use App\Models\PlotReservation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class PlotReservationController extends Controller
{
    /**
     * Display listing of reservations for admin management.
     */
    public function indexAdmin(Request $request)
    {
        $query = PlotReservation::with(['plot', 'user'])->orderBy('created_at', 'desc');

        // Multi-tenant Scoping: Offices manage ONLY reservations bound to their properties!
        if ($request->user()->isOffice()) {
            $query->whereHas('plot', function ($q) use ($request) {
                $q->where('user_id', $request->user()->id);
            });
        }

        $reservations = $query->paginate(15);

        return Inertia::render('ReservationsList', [
            'reservations' => $reservations
        ]);
    }

    /**
     * Create a reservation request (Public/Internal API)
     */
    public function store(Request $request, $plotId)
    {
        $request->validate([
            'customer_name'  => 'required|string|max:255',
            'customer_phone' => 'required|string|max:255',
            'notes'          => 'nullable|string'
        ]);

        $plot = Plot::findOrFail($plotId);

        // Prevent booking already locked plots
        if (!in_array($plot->status, ['available', 'draft'])) {
            return response()->json([
                'success' => false,
                'message' => 'عذراً، هذا المحضر غير متاح للحجز حالياً.'
            ], 422);
        }

        try {
            DB::beginTransaction();

            // 1. Create Reservation Record
            $reservation = PlotReservation::create([
                'plot_id'        => $plot->id,
                'user_id'        => auth()->id(), // Bind to registered accounts seamlessly!
                'customer_name'  => $request->input('customer_name'),
                'customer_phone' => $request->input('customer_phone'),
                'notes'          => $request->input('notes'),
                'status'         => 'pending', // custom status tracking admin review
                'expires_at'     => now()->addHours(48) // enforce strict 48 hours limit
            ]);

            // 2. Temporarily mark Plot as reserved so others cannot double-book immediately
            $plot->update(['status' => 'reserved']);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'تم إرسال طلب الحجز بنجاح! سنتواصل معك قريباً للتعميد.',
                'reservation' => $reservation
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'عذراً، حدث خطأ فني أثناء إرسال الطلب.'
            ], 500);
        }
    }

    /**
     * Admin action to update status of a reservation (e.g., Accept / Cancel)
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:pending,active,completed,cancelled'
        ]);

        $res = PlotReservation::findOrFail($id);
        $newStatus = $request->input('status');
        
        try {
            DB::beginTransaction();
            
            $res->update(['status' => $newStatus]);

            // Business Logic Hook: If cancelled, release plot back to available
            if ($newStatus === 'cancelled') {
                $res->plot()->update(['status' => 'available']);
            } 
            // If Completed (Sold), mark as Sold
            elseif ($newStatus === 'completed') {
                $res->plot()->update(['status' => 'sold']);
            }
            // If active (approved), keep reserved
            elseif ($newStatus === 'active') {
                $res->plot()->update(['status' => 'reserved']);
            }

            DB::commit();

            return back()->with('success', 'تم تحديث حالة الحجز بنجاح.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'فشل تحديث حالة الحجز']);
        }
    }
}
