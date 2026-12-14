<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    $governorates = \App\Models\Governorate::with('regions')->orderBy('name')->get();
    return Inertia::render('Welcome', [
        'canLogin'      => Route::has('login'),
        'canRegister'   => Route::has('register'),
        'governorates'  => $governorates,
    ]);
})->name('home');

Route::get('/about',   function() { return Inertia::render('AboutUs'); })->name('about');
Route::get('/faq',     function() { return Inertia::render('FAQ'); })->name('faq');
Route::get('/contact', function() { return Inertia::render('ContactUs'); })->name('contact');

// Booking route (public API)
Route::post('/plots/{plot}/book', [\App\Http\Controllers\PlotReservationController::class, 'store'])->name('plots.book');
// Public listing of plots for the main map
Route::get('/plots', [\App\Http\Controllers\PlotController::class, 'index'])->name('plots.index');

Route::get('/dashboard', function (\Illuminate\Http\Request $request) {
    $user = $request->user();
    
    if ($user->isNormalUser()) {
        return redirect('/'); // Ordinary clients browse directly from frontend
    }

    // ⚠️ Security Gate: Prevent Pending Offices from accessing internal workflows!
    if ($user->isOffice() && $user->isPending()) {
        return Inertia::render('Auth/PendingVerification');
    }

    // Multi-tenant Data Resolution!
    $plotQuery = \App\Models\Plot::query();
    
    // Offices only see THEIR own plots and reservations!
    if ($user->isOffice()) {
        $plotQuery->where('user_id', $user->id);
    }
    
    $plots = $plotQuery->get();
    
    $stats = [
        'total' => $plots->count(),
        'available' => $plots->where('status', 'available')->count(),
        'reserved' => $plots->where('status', 'reserved')->count(),
        'sold' => $plots->where('status', 'sold')->count(),
        'draft' => $plots->where('status', 'draft')->count(),
    ];

    if ($user->isOffice()) {
        // Resolve recent reservations specific to office inventories
        $recentReservations = \App\Models\PlotReservation::whereIn('plot_id', $plots->pluck('id'))
            ->with(['plot', 'user'])
            ->latest()
            ->limit(5)
            ->get()
            ->map(function ($r) {
                return [
                    'id' => $r->id,
                    'customer' => $r->user?->name ?? 'عميل غير مسجل',
                    'plot_number' => $r->plot?->plot_number ?? '#',
                    'status' => $r->status === 'active' ? 'نشط' : 'ملغي',
                    'date' => $r->created_at->format('Y-m-d H:i'),
                ];
            });

        return Inertia::render('Office/Dashboard', [
            'stats' => $stats,
            'recentReservations' => $recentReservations
        ]);
    }

    // SuperAdmin defaults
    $recentReservations = [
        ['id' => 105, 'customer' => 'أحمد محمد', 'status' => 'محجوز', 'date' => '2024-05-20 14:30', 'expiry' => '2024-05-21 14:30'],
        ['id' => 115, 'customer' => 'سارة علي', 'status' => 'محجوز', 'date' => '2024-05-20 10:15', 'expiry' => '2024-05-21 10:15'],
        ['id' => 132, 'customer' => 'محمد خالد', 'status' => 'مباع', 'date' => '2024-05-19 16:45', 'expiry' => '2024-05-20 16:45'],
    ];

    return Inertia::render('Dashboard', [
        'stats' => $stats,
        'recentReservations' => $recentReservations
    ]);
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::post('/plots', [\App\Http\Controllers\PlotController::class, 'store'])->name('plots.store');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Self-Service User Booking History API (Spatial & Fly-To Compatible)
    Route::get('/api/my-reservations', function (\Illuminate\Http\Request $request) {
        $reservations = \App\Models\PlotReservation::where('user_id', $request->user()->id)
            ->with(['plot.governorate', 'plot.region'])
            ->latest()
            ->get()
            ->map(function ($r) {
                $geom = null;
                if ($r->plot) {
                    $detailedPlot = \App\Models\Plot::withGeoJson()->find($r->plot_id);
                    if ($detailedPlot && $detailedPlot->geometry_geojson) {
                        $geom = json_decode($detailedPlot->geometry_geojson);
                    }
                }
                return [
                    'id' => $r->id,
                    'status' => $r->status, // pending | active | expired
                    'created_at' => $r->created_at->format('Y-m-d H:i'),
                    'expires_at' => $r->expires_at?->toIso8601String(),
                    'plot' => $r->plot ? [
                        'id' => $r->plot->id,
                        'plot_number' => $r->plot->plot_number,
                        'price' => $r->plot->price,
                        'declared_area' => $r->plot->declared_area,
                        'geometry' => $geom,
                        'gov_name' => $r->plot->governorate?->name,
                        'reg_name' => $r->plot->region?->name,
                    ] : null
                ];
            });
        return response()->json($reservations);
    });

    // Enterprise GIS Map Editor
    Route::get('/map-editor', function (\Illuminate\Http\Request $request) {
        $governorates = \App\Models\Governorate::with('regions')->orderBy('name')->get();
        
        $activePlot = null;
        if ($request->has('plot_id')) {
            $activePlot = \App\Models\Plot::withGeoJson()->find($request->input('plot_id'));
            if ($activePlot) {
                // Make sure Vue receives valid JSON struct instead of plain string for easy consumption
                $activePlot->geometry = json_decode($activePlot->geometry_geojson);
            }
        }

        return Inertia::render('MapEditor', [
            'governorates' => $governorates,
            'preSelectedPlot' => $activePlot
        ]);
    })->name('map.editor');

    Route::get('/admin/plots', [\App\Http\Controllers\PlotController::class, 'indexAdmin'])->name('plots.indexAdmin');
    
    // Reservations management
    Route::get('/admin/reservations', [\App\Http\Controllers\PlotReservationController::class, 'indexAdmin'])->name('reservations.indexAdmin');
    Route::put('/admin/reservations/{reservation}', [\App\Http\Controllers\PlotReservationController::class, 'update'])->name('reservations.update');

    // Additional Admin Modules
    Route::get('/admin/sales', [\App\Http\Controllers\SalesController::class, 'index'])->name('admin.sales');
    Route::delete('/admin/sales/{id}', [\App\Http\Controllers\SalesController::class, 'destroy'])->name('admin.sales.destroy');
    
    // Split Entity Directory Management
    Route::get('/admin/customers', [\App\Http\Controllers\CustomerController::class, 'indexClients'])->name('admin.customers');
    Route::get('/admin/offices',   [\App\Http\Controllers\CustomerController::class, 'indexOffices'])->name('admin.offices');
    
    // Resource Shared Handler
    Route::post('/admin/directory', [\App\Http\Controllers\CustomerController::class, 'store'])->name('admin.directory.store');
    Route::put('/admin/directory/{customer}', [\App\Http\Controllers\CustomerController::class, 'update'])->name('admin.directory.update');
    Route::delete('/admin/directory/{customer}', [\App\Http\Controllers\CustomerController::class, 'destroy'])->name('admin.directory.destroy');
    Route::post('/admin/directory/{customer}/toggle-suspend', [\App\Http\Controllers\CustomerController::class, 'toggleSuspend'])->name('admin.directory.toggleSuspend');

    // Verify Pending Self-Registered Office User Accounts
    Route::post('/admin/users/{user}/approve', [\App\Http\Controllers\CustomerController::class, 'approveUser'])->name('admin.users.approve');
    Route::post('/admin/users/{user}/reject',  [\App\Http\Controllers\CustomerController::class, 'rejectUser'])->name('admin.users.reject');
    Route::get('/admin/reports',   [\App\Http\Controllers\ReportsController::class, 'index'])->name('admin.reports');
    Route::get('/admin/settings', [\App\Http\Controllers\SettingsController::class, 'index'])->name('admin.settings');
    Route::post('/admin/settings', [\App\Http\Controllers\SettingsController::class, 'update'])->name('admin.settings.update');

    // Plot API routes (Modify operations restricted to Auth)
    Route::resource('plots', \App\Http\Controllers\PlotController::class)->except(['index']);
});

require __DIR__.'/auth.php';
