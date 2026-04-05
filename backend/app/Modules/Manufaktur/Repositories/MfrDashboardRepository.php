<?php

namespace App\Modules\Manufaktur\Repositories;

use App\Modules\Manufaktur\Models\MfrWorkOrder;
use App\Modules\Manufaktur\Models\MfrRawMaterial;
use App\Modules\Manufaktur\Models\MfrSalesOrder;
use Carbon\Carbon;

class MfrDashboardRepository
{
    public function getSummary(): array
    {
        $today      = Carbon::today();
        $thisMonth  = Carbon::now()->startOfMonth();
        $lastMonth  = Carbon::now()->subMonth()->startOfMonth();
        $lastMonthEnd = Carbon::now()->subMonth()->endOfMonth();

        $woToday     = MfrWorkOrder::whereDate('created_at', $today)->count();
        $woActive    = MfrWorkOrder::where('status', 'in_progress')->count();
        $woDone      = MfrWorkOrder::where('status', 'completed')->whereDate('completed_date', $today)->count();

        $lowStockItems = MfrRawMaterial::whereColumn('stock_qty', '<=', 'reorder_point')->count();

        $revThisMonth = MfrSalesOrder::where('status', '!=', 'canceled')
            ->where('created_at', '>=', $thisMonth)->sum('total_amount');
        $revLastMonth = MfrSalesOrder::where('status', '!=', 'canceled')
            ->whereBetween('created_at', [$lastMonth, $lastMonthEnd])->sum('total_amount');
        $hppThisMonth = MfrSalesOrder::where('status', '!=', 'canceled')
            ->where('created_at', '>=', $thisMonth)->sum('total_hpp');

        $revenueGrowth = $revLastMonth > 0
            ? round((($revThisMonth - $revLastMonth) / $revLastMonth) * 100, 1)
            : 0;

        // Monthly chart (last 6 months)
        $chart = [];
        for ($i = 5; $i >= 0; $i--) {
            $month    = Carbon::now()->subMonths($i);
            $rev      = MfrSalesOrder::where('status', '!=', 'canceled')
                ->whereYear('created_at', $month->year)->whereMonth('created_at', $month->month)
                ->sum('total_amount');
            $cost     = MfrSalesOrder::where('status', '!=', 'canceled')
                ->whereYear('created_at', $month->year)->whereMonth('created_at', $month->month)
                ->sum('total_hpp');
            $chart[] = ['month' => $month->format('M'), 'revenue' => $rev, 'cost' => $cost];
        }

        // Top products by sales qty this month
        $topProducts = MfrSalesOrder::with('items.finishedProduct')
            ->where('status', '!=', 'canceled')
            ->where('created_at', '>=', $thisMonth)
            ->get()
            ->flatMap->items
            ->groupBy('finished_product_id')
            ->map(fn($items) => [
                'name'    => $items->first()->finishedProduct->name ?? '(deleted)',
                'qty'     => $items->sum('qty'),
                'revenue' => $items->sum('subtotal'),
            ])
            ->sortByDesc('revenue')
            ->values()
            ->take(5);

        // Low stock materials
        $criticalStock = MfrRawMaterial::whereColumn('stock_qty', '<=', 'reorder_point')
            ->get(['name', 'stock_qty', 'reorder_point', 'unit']);

        return [
            'wo_today'         => $woToday,
            'wo_active'        => $woActive,
            'wo_done_today'    => $woDone,
            'low_stock_count'  => $lowStockItems,
            'revenue_month'    => $revThisMonth,
            'hpp_month'        => $hppThisMonth,
            'gross_profit'     => $revThisMonth - $hppThisMonth,
            'revenue_growth'   => $revenueGrowth,
            'chart'            => $chart,
            'top_products'     => $topProducts,
            'critical_stock'   => $criticalStock,
        ];
    }
}
