<?php

namespace App\Http\Controllers;

use App\Models\PlotReservation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class SalesController extends Controller
{
    /**
     * Aggregated View of all Completed Invoices/Sales derived from Reservations.
     */
    public function index()
    {
        // Fetch Completed Reservations which technically constitute active SALES
        $salesQuery = PlotReservation::with(['plot.governorate'])
            ->where('status', 'completed')
            ->orderBy('updated_at', 'desc');
            
        $salesPaginated = $salesQuery->paginate(10);

        // Aggregate Financial Stats dynamically from database
        $allCompleted = PlotReservation::where('status', 'completed')
            ->with('plot')
            ->get();

        $todaySalesCount = $allCompleted->where('updated_at', '>=', now()->startOfDay())->count();
        
        // Calculate total amount summing (plot unit price * declared area)
        $monthRevenue = $allCompleted->where('updated_at', '>=', now()->startOfMonth())
            ->sum(fn($res) => $res->plot ? (float)$res->plot->price * (float)$res->plot->declared_area : 0);
            
        $todayRevenue = $allCompleted->where('updated_at', '>=', now()->startOfDay())
            ->sum(fn($res) => $res->plot ? (float)$res->plot->price * (float)$res->plot->declared_area : 0);

        return Inertia::render('Admin/Sales', [
            'sales' => $salesPaginated,
            'stats' => [
                'today_revenue'  => $todayRevenue,
                'completed_month' => $allCompleted->where('updated_at', '>=', now()->startOfMonth())->count(),
                'month_revenue'  => $monthRevenue,
            ]
        ]);
    }

    /**
     * Explicitly Cancel/Delete a recorded sale. Reverts Plot back to Availability pool.
     */
    public function destroy($id)
    {
        $res = PlotReservation::findOrFail($id);
        
        try {
            DB::transaction(function () use ($res) {
                // Revert linked plot back into general availability pool natively
                if ($res->plot) {
                    $res->plot->update(['status' => 'available']);
                }
                
                // Delete the transaction receipt securely
                $res->delete();
            });

            return back()->with('success', 'تم حذف الفاتورة وإعادة المحضر للمخزون المتاح بنجاح.');
            
        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'فشل في تنفيذ عملية حذف الفاتورة.']);
        }
    }
}
