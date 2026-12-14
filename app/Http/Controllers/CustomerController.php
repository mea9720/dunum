<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Governorate;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;

class CustomerController extends Controller
{
    /**
     * Manage Individual Customers (العملاء المستقلين)
     */
    public function indexClients(Request $request)
    {
        $query = Customer::with('user')->where('type', 'individual')->orderBy('created_at', 'desc');

        // 🔒 Scoped Client Directory: Offices only see clients they've interacted with!
        if ($request->user()->isOffice()) {
            $officePlotIds = \App\Models\Plot::where('user_id', $request->user()->id)->pluck('id');
            
            // Retrieve all user identifiers and phone records from reservations bound to their plots!
            $reservations = \App\Models\PlotReservation::whereIn('plot_id', $officePlotIds)->get();
            $clientUserIds = $reservations->pluck('user_id')->filter()->unique();
            $clientPhones = $reservations->pluck('customer_phone')->filter()->unique();

            $query->where(function($q) use ($clientUserIds, $clientPhones) {
                $q->whereIn('user_id', $clientUserIds)
                  ->orWhereIn('phone', $clientPhones);
            });
        }
        
        if ($request->has('search')) {
            $search = $request->input('search');
            $query->where(function($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('phone', 'LIKE', "%{$search}%");
            });
        }

        return Inertia::render('Admin/Customers/Index', [
            'customers' => $query->paginate(15),
            'governorates' => Governorate::all(),
            'filters' => $request->only(['search'])
        ]);
    }

    /**
     * Manage Real Estate Offices (المكاتب العقارية)
     */
    public function indexOffices(Request $request)
    {
        $query = Customer::with('user')->where('type', 'office')->orderBy('created_at', 'desc');
        
        if ($request->has('search')) {
            $search = $request->input('search');
            $query->where(function($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('phone', 'LIKE', "%{$search}%");
            });
        }

        // Fetch real-time registered Office accounts awaiting verification!
        $pendingOffices = User::where('role', 'office')
            ->where('status', 'pending')
            ->latest()
            ->get();

        return Inertia::render('Admin/Offices/Index', [
            'offices' => $query->paginate(15),
            'pendingOffices' => $pendingOffices,
            'governorates' => Governorate::all(),
            'filters' => $request->only(['search'])
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => ['required', 'string', 'regex:/^\+96309[0-9]{8}$/'], // Ensures +963 09xxxxxxxx exactly
            'email' => 'required|email|unique:users,email',
            'type' => 'required|in:individual,office',
            'notes' => 'nullable|string',
            'location' => 'nullable|string|max:255',
            'password' => 'required|string|min:8|confirmed',
        ], [
            'phone.regex' => 'يجب أن يبدأ رقم الهاتف بـ +963 ويتبعه رقم سوري يبدأ بـ 09 ومكون من 10 أرقام.',
            'email.unique' => 'هذا البريد الإلكتروني مستخدم بالفعل لحساب آخر.'
        ]);

        DB::transaction(function() use ($validated) {
            // 1. Create Auth User Account
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
            ]);

            // 2. Create Related Profile
            Customer::create([
                'name' => $validated['name'],
                'phone' => $validated['phone'],
                'email' => $validated['email'],
                'type' => $validated['type'],
                'notes' => $validated['notes'] ?? null,
                'location' => $validated['location'] ?? null,
                'user_id' => $user->id
            ]);
        });

        return back()->with('success', 'تم إنشاء حساب العميل بنجاح.');
    }

    public function update(Request $request, Customer $customer)
    {
        $userRule = $customer->user_id ? ',' . $customer->user_id : '';
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => ['required', 'string', 'regex:/^\+96309[0-9]{8}$/'],
            'email' => 'required|email|unique:users,email' . $userRule,
            'notes' => 'nullable|string',
            'location' => 'nullable|string|max:255',
            'password' => 'nullable|string|min:8|confirmed',
        ]);

        DB::transaction(function() use ($validated, $customer) {
            // Update Profile
            $customer->update([
                'name' => $validated['name'],
                'phone' => $validated['phone'],
                'email' => $validated['email'],
                'notes' => $validated['notes'] ?? null,
                'location' => $validated['location'] ?? null,
            ]);

            // Update Auth Account
            if ($customer->user) {
                $updateData = [
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                ];
                
                if (!empty($validated['password'])) {
                    $updateData['password'] = Hash::make($validated['password']);
                }
                
                $customer->user->update($updateData);
            }
        });

        return back()->with('success', 'تم تحديث بيانات وحساب العميل بنجاح.');
    }

    public function destroy(Customer $customer)
    {
        $customer->delete();
        return back()->with('success', 'تم حذف السجل بنجاح.');
    }

    /**
     * Toggle suspension status of a specific office/customer profile.
     */
    public function toggleSuspend(Customer $customer)
    {
        $customer->update([
            'is_suspended' => !$customer->is_suspended
        ]);

        $statusMsg = $customer->is_suspended ? 'تعليق العمل بنجاح' : 'إعادة تفعيل الحساب بنجاح';
        return back()->with('success', "تم {$statusMsg}.");
    }

    /**
     * Verify and Approve self-registered Office user accounts.
     */
    public function approveUser(Request $request, User $user)
    {
        if (!$user->isOffice() || !$user->isPending()) {
            return back()->withErrors(['error' => 'هذا الحساب غير معلق أو لا يملك صلاحيات مكتب.']);
        }

        DB::transaction(function() use ($user) {
            // 1. Activate the main user account
            $user->update(['status' => 'active']);

            // 2. Mirror profile in the Partners Customer database
            Customer::create([
                'name' => $user->company_name ?? $user->name,
                'phone' => $user->phone ?? '+96309',
                'email' => $user->email,
                'type' => 'office',
                'location' => $user->address,
                'user_id' => $user->id
            ]);
        });

        return back()->with('success', '🎉 تم تفعيل حساب المكتب بنجاح وإضافته لدليل الشركاء!');
    }

    /**
     * Reject and purge pending office registrations.
     */
    public function rejectUser(Request $request, User $user)
    {
        if (!$user->isOffice() || !$user->isPending()) {
            return back()->withErrors(['error' => 'تعذر تنفيذ العملية على هذا الحساب.']);
        }

        // Delete account completely if verification is rejected!
        $user->delete();

        return back()->with('success', 'تم رفض طلب تسجيل المكتب وحذف البيانات.');
    }
}
