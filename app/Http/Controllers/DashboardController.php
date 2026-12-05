<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $today = Carbon::today();
        $monthStart = Carbon::now()->startOfMonth();
        $monthEnd = Carbon::now()->endOfMonth();

        // إجمالي المبيعات اليوم
        $todaySales = Sale::whereDate('created_at', $today)->sum('total');

        // إجمالي المبيعات خلال الشهر الحالي
        $monthSales = Sale::whereBetween('created_at', [$monthStart, $monthEnd])->sum('total');

        // عدد فواتير المبيعات اليوم
        $todayInvoices = Sale::whereDate('created_at', $today)->count();

        // عدد المنتجات منخفضة المخزون
        $lowStockCount = Product::where('stock', '<=', 3)->count();

        // المنتجات منخفضة المخزون
        $lowStockProducts = Product::where('stock', '<=', 3)
            ->orderBy('stock')
            ->get();

        // إيرادات آخر 7 أيام
        $salesChart = Sale::select(
            DB::raw('DATE(created_at) as date'),
            DB::raw('SUM(total) as total')
        )
            ->whereDate('created_at', '>=', Carbon::today()->subDays(6))
            ->groupBy(DB::raw('DATE(created_at)'))
            ->orderBy('date')
            ->pluck('total', 'date');

        $chartLabels = [];
        $chartValues = [];

        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $key = $date->toDateString();

            $chartLabels[] = $date->format('d/m');
            $chartValues[] = (float) ($salesChart[$key] ?? 0);
        }

        // أحدث 5 مبيعات
        $latestSales = Sale::with('customer')
            ->latest()
            ->take(5)
            ->get();

        return view('dashboard', compact(
            'todaySales',
            'monthSales',
            'todayInvoices',
            'lowStockCount',
            'lowStockProducts',
            'chartLabels',
            'chartValues',
            'latestSales'
        ));
    }
}
