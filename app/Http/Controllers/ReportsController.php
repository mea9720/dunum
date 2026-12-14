<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Governorate;
use App\Models\Plot;
use App\Models\PlotReservation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class ReportsController extends Controller
{
    public function index()
    {
        // 1. Overall Status Counts
        $totalPlots = Plot::count();
        $statusCounts = Plot::select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->get()
            ->pluck('total', 'status')
            ->toArray();

        $plotsAvailable = $statusCounts['available'] ?? 0;
        $plotsSold = $statusCounts['sold'] ?? 0;
        $plotsReserved = $statusCounts['reserved'] ?? 0;

        // 2. Total Revenue Derived from Completed Reservations (Price per Meter * Declared Area)
        $totalRevenue = PlotReservation::where('plot_reservations.status', 'completed')
            ->join('plots', 'plot_reservations.plot_id', '=', 'plots.id')
            ->select(DB::raw('SUM(plots.price * plots.declared_area) as revenue'))
            ->value('revenue') ?? 0;

        // 3. Monthly Sales Data for the Bar Chart (Current Year)
        $driver = DB::getDriverName();
        if ($driver === 'sqlite') {
            $monthExpr = DB::raw('strftime("%m", plot_reservations.created_at) as month');
        } elseif ($driver === 'pgsql') {
            // PostgreSQL specific native month padding extractor
            $monthExpr = DB::raw("TO_CHAR(plot_reservations.created_at, 'MM') as month");
        } else {
            // MySQL / Standard SQL fallback
            $monthExpr = DB::raw('MONTH(plot_reservations.created_at) as month');
        }

        $monthlySalesRaw = PlotReservation::where('plot_reservations.status', 'completed')
            ->join('plots', 'plot_reservations.plot_id', '=', 'plots.id')
            ->select(
                $monthExpr,
                DB::raw('SUM(plots.price * plots.declared_area) as total')
            )
            ->whereYear('plot_reservations.created_at', date('Y'))
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        // Ensure all months have a baseline value for Vue UI rendering.
        $monthsNames = ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];
        $monthlySales = [];
        foreach ($monthsNames as $index => $name) {
            $formattedMonth = str_pad($index + 1, 2, '0', STR_PAD_LEFT);
            $rawMatch = $monthlySalesRaw->firstWhere('month', $formattedMonth);
            $monthlySales[] = [
                'name' => $name,
                'total' => $rawMatch ? (float)$rawMatch->total : 0
            ];
        }

        // 4. Geographical Distribution (Plots per Governorate)
        $geoDistribution = Governorate::withCount('plots')
            ->orderBy('plots_count', 'desc')
            ->take(5)
            ->get(['id', 'name', 'plots_count']);

        // 5. Miscellaneous KPIs
        $totalCustomers = Customer::where('type', 'individual')->count();
        $totalOffices = Customer::where('type', 'office')->count();
        $activeReservations = Plot::where('status', 'reserved')->count();

        return Inertia::render('Admin/Reports', [
            'stats' => [
                'plots' => [
                    'total' => $totalPlots,
                    'available' => $plotsAvailable,
                    'sold' => $plotsSold,
                    'reserved' => $plotsReserved
                ],
                'revenue' => (float)$totalRevenue,
                'customers' => $totalCustomers,
                'offices' => $totalOffices,
                'reservations' => $activeReservations
            ],
            'monthlySales' => $monthlySales,
            'geoDistribution' => $geoDistribution
        ]);
    }
}
