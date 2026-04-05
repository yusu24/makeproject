<?php

namespace App\Modules\Retail\Controllers;

use App\Core\Services\TenantService;
use App\Modules\Retail\Models\Expense;
use App\Modules\Retail\Models\Product;
use App\Modules\Retail\Models\Purchase;
use App\Modules\Retail\Models\Sale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class ReportController extends BaseRetailController
{
    protected $tenantService;

    public function __construct(TenantService $tenantService)
    {
        $this->tenantService = $tenantService;
    }

    /**
     * Dashboard Analytics - Optimized with Indexes
     */
    public function getSummary(Request $request)
    {
        $tenant = $this->tenantService->getTenant();
        $tenantId = $tenant ? $tenant->id : null;
        $range = $request->get('range', '7days');
        $startDate = $this->getStartDate($range);

        // Use indexed columns (tenant_id, created_at)
        $totalRevenue = Sale::where('tenant_id', $tenantId)
            ->where('created_at', '>=', $startDate)
            ->sum('total');
            
        $totalOrders = Sale::where('tenant_id', $tenantId)
            ->where('created_at', '>=', $startDate)
            ->count();
        
        // Optimized profit calculation using indexed joins
        $totalProfit = DB::table('retail_sale_items')
            ->join('retail_sales', 'retail_sale_items.sale_id', '=', 'retail_sales.id')
            ->join('retail_products', 'retail_sale_items.product_id', '=', 'retail_products.id')
            ->where('retail_sales.tenant_id', $tenantId)
            ->where('retail_sales.created_at', '>=', $startDate)
            ->sum(DB::raw('retail_sale_items.quantity * (retail_sale_items.price - retail_products.cost)'));

        $avgCart = $totalOrders > 0 ? $totalRevenue / $totalOrders : 0;

        return $this->successResponse([
            'total_revenue' => (float)$totalRevenue,
            'total_profit' => (float)$totalProfit,
            'total_orders' => $totalOrders,
            'avg_cart' => (float)$avgCart
        ]);
    }

    public function getSalesChart(Request $request)
    {
        $tenant = $this->tenantService->getTenant();
        $tenantId = $tenant ? $tenant->id : null;
        $range = $request->get('range', '7days');
        $days = $this->getDaysCount($range);
        $startDate = $this->getStartDate($range);
        
        // Optimized: Single query with GROUP BY instead of loop
        $salesData = Sale::where('tenant_id', $tenantId)
            ->where('created_at', '>=', $startDate)
            ->selectRaw('DATE(created_at) as date, SUM(total) as daily_total')
            ->groupBy('date')
            ->orderBy('date')
            ->get()
            ->keyBy('date');
        
        $labels = [];
        $data = [];

        for ($i = $days - 1; $i >= 0; $i--) {
            $date = Carbon::now()->subDays($i);
            $dateStr = $date->format('Y-m-d');
            $labels[] = $date->locale('id')->isoFormat('DD MMM');
            $data[] = $salesData->get($dateStr)->daily_total ?? 0;
        }

        return $this->successResponse([
            'labels' => $labels,
            'data' => $data
        ]);
    }

    public function getTopProducts(Request $request)
    {
        $tenant = $this->tenantService->getTenant();
        $tenantId = $tenant ? $tenant->id : null;
        $range = $request->get('range', '7days');
        $startDate = $this->getStartDate($range);

        // Use indexed columns for optimal performance
        $products = DB::table('retail_sale_items')
            ->join('retail_sales', 'retail_sale_items.sale_id', '=', 'retail_sales.id')
            ->join('retail_products', 'retail_sale_items.product_id', '=', 'retail_products.id')
            ->where('retail_sales.tenant_id', $tenantId)
            ->where('retail_sales.created_at', '>=', $startDate)
            ->select(
                'retail_products.name',
                DB::raw('SUM(retail_sale_items.quantity) as total_sold'),
                DB::raw('SUM(retail_sale_items.quantity * retail_sale_items.price) as total_revenue')
            )
            ->groupBy('retail_products.id', 'retail_products.name')
            ->orderByDesc('total_revenue')
            ->limit(10) // Increased from 5 for better insights
            ->get();

        return $this->successResponse($products);
    }

    public function getCategoryDistribution(Request $request)
    {
        $tenant = $this->tenantService->getTenant();
        $tenantId = $tenant ? $tenant->id : null;
        $range = $request->get('range', '7days');
        $startDate = $this->getStartDate($range);

        $categories = DB::table('retail_sale_items')
            ->join('retail_sales', 'retail_sale_items.sale_id', '=', 'retail_sales.id')
            ->join('retail_products', 'retail_sale_items.product_id', '=', 'retail_products.id')
            ->join('retail_categories', 'retail_products.category_id', '=', 'retail_categories.id')
            ->where('retail_sales.tenant_id', $tenantId)
            ->where('retail_sales.created_at', '>=', $startDate)
            ->select(
                'retail_categories.name',
                DB::raw('SUM(retail_sale_items.quantity) as total_quantity')
            )
            ->groupBy('retail_categories.id', 'retail_categories.name')
            ->orderByDesc('total_quantity')
            ->get();

        return $this->successResponse($categories);
    }

    /**
     * Dashboard Analytics with 1-minute Cache
     */
    public function getDashboard(Request $request)
    {
        $tenant = $this->tenantService->getTenant();
        $tenantId = $tenant ? $tenant->id : null;
        $range = $request->get('range', '7days');

        $cacheKey = "dashboard_stats_{$tenantId}_{$range}";

        return Cache::remember($cacheKey, 60, function () use ($tenantId, $range) {
            $startDate = $this->getStartDate($range);

            $totalRevenue = Sale::where('created_at', '>=', $startDate)->sum('total');
            $totalOrders = Sale::where('created_at', '>=', $startDate)->count();
            $avgOrderValue = $totalOrders > 0 ? $totalRevenue / $totalOrders : 0;

            // COGS Estimation (SaleItem price vs Product cost)
            $totalCogs = DB::table('retail_sale_items')
                ->join('retail_sales', 'retail_sale_items.sale_id', '=', 'retail_sales.id')
                ->join('retail_products', 'retail_sale_items.product_id', '=', 'retail_products.id')
                ->where('retail_sales.tenant_id', $tenantId)
                ->where('retail_sales.created_at', '>=', $startDate)
                ->sum(DB::raw('retail_sale_items.quantity * retail_products.cost'));

            $expenses = Expense::where('date', '>=', $startDate)->sum('amount');
            $netProfit = $totalRevenue - $totalCogs - $expenses;

            // Chart Data
            $days = $this->getDaysCount($range);
            $chartLabels = [];
            $revenueData = [];
            $profitData = [];

            for ($i = $days - 1; $i >= 0; $i--) {
                $date = Carbon::now()->subDays($i)->format('Y-m-d');
                $chartLabels[] = Carbon::now()->subDays($i)->locale('id')->isoFormat('ddd');
                
                $dailyRev = Sale::whereDate('created_at', $date)->sum('total');
                $revenueData[] = $dailyRev;
                
                $dailyCogs = DB::table('retail_sale_items')
                    ->join('retail_sales', 'retail_sale_items.sale_id', '=', 'retail_sales.id')
                    ->join('retail_products', 'retail_sale_items.product_id', '=', 'retail_products.id')
                    ->where('retail_sales.tenant_id', $tenantId)
                    ->whereDate('retail_sales.created_at', $date)
                    ->sum(DB::raw('retail_sale_items.quantity * retail_products.cost'));
                
                $dailyExp = Expense::whereDate('date', $date)->sum('amount');
                $profitData[] = $dailyRev - $dailyCogs - $dailyExp;
            }

            return [
                'kpis' => [
                    'total_revenue' => $totalRevenue,
                    'net_profit' => $netProfit,
                    'total_orders' => $totalOrders,
                    'avg_order_value' => $avgOrderValue,
                ],
                'charts' => [
                    'labels' => $chartLabels,
                    'revenue' => $revenueData,
                    'profit' => $profitData
                ],
                'top_products' => $this->getTopProductsData($tenantId, $startDate),
                'stock_alerts' => Product::whereColumn('stock', '<=', 'min_stock')->limit(5)->get(['id', 'name', 'stock', 'min_stock'])
            ];
        });
    }

    /**
     * Profit & Loss Statement (Revenue - COGS - Expenses)
     */
    public function getProfitLoss(Request $request)
    {
        $tenant = $this->tenantService->getTenant();
        $tenantId = $tenant ? $tenant->id : null;
        $range = $request->get('range', 'month');
        $startDate = $this->getStartDate($range);

        $sales = Sale::where('created_at', '>=', $startDate)->sum('total');
        
        $cogs = DB::table('retail_sale_items')
            ->join('retail_sales', 'retail_sale_items.sale_id', '=', 'retail_sales.id')
            ->join('retail_products', 'retail_sale_items.product_id', '=', 'retail_products.id')
            ->where('retail_sales.tenant_id', $tenantId)
            ->where('retail_sales.created_at', '>=', $startDate)
            ->sum(DB::raw('retail_sale_items.quantity * retail_products.cost'));

        $grossProfit = $sales - $cogs;
        
        $expenses = Expense::where('date', '>=', $startDate)
            ->select('category', DB::raw('SUM(amount) as total'))
            ->groupBy('category')
            ->get();

        $totalExpenses = $expenses->sum('total');
        $netProfit = $grossProfit - $totalExpenses;

        return response()->json([
            'revenue' => $sales,
            'cogs' => $cogs,
            'gross_profit' => $grossProfit,
            'expenses' => $expenses,
            'total_expenses' => $totalExpenses,
            'net_profit' => $netProfit,
            'margin_percentage' => $sales > 0 ? ($netProfit / $sales) * 100 : 0
        ]);
    }

    /**
     * Cash Flow Report
     */
    public function getCashFlow(Request $request)
    {
        $tenant = $this->tenantService->getTenant();
        $range = $request->get('range', 'month');
        $startDate = $this->getStartDate($range);

        // Kas Masuk: From Payments linked to Sales (paymentable_type contains Sale)
        $cashIn = \App\Modules\Retail\Models\Payment::where('created_at', '>=', $startDate)
            ->where('paymentable_type', 'like', '%Sale%')
            ->sum('amount');

        // Kas Keluar: From Payments linked to Purchase
        $purchaseOut = \App\Modules\Retail\Models\Payment::where('created_at', '>=', $startDate)
            ->where('paymentable_type', 'like', '%Purchase%')
            ->sum('amount');
        
        $expenseOut = Expense::where('date', '>=', $startDate)
            ->sum('amount');

        return response()->json([
            'cash_in' => (float)$cashIn,
            'cash_out' => (float)($purchaseOut + $expenseOut),
            'breakdown_out' => [
                'purchases' => (float)$purchaseOut,
                'expenses' => (float)$expenseOut
            ],
            'net_cash_flow' => (float)($cashIn - ($purchaseOut + $expenseOut))
        ]);
    }

    /**
     * Stocks & Inventory Valuation
     */
    public function getStocks(Request $request)
    {
        $totalItems = Product::count();
        $lowStockCount = Product::whereColumn('stock', '<=', 'min_stock')->count();
        $outOfStockCount = Product::where('stock', '<=', 0)->count();
        
        $inventoryValue = Product::select(DB::raw('SUM(stock * cost) as total_value'))->first()->total_value;

        $movements = DB::table('retail_stock_movements')
            ->join('retail_products', 'retail_stock_movements.product_id', '=', 'retail_products.id')
            ->select('retail_products.name', 'retail_stock_movements.*')
            ->latest('retail_stock_movements.created_at')
            ->limit(10)
            ->get();

        return response()->json([
            'total_items' => $totalItems,
            'low_stock' => $lowStockCount,
            'out_of_stock' => $outOfStockCount,
            'inventory_value' => (float)$inventoryValue,
            'recent_movements' => $movements
        ]);
    }

    /**
     * Detailed Sales Report with Filters
     */
    public function getSales(Request $request)
    {
        $query = Sale::with(['customer', 'items.product']);

        if ($request->has('start_date')) {
            $query->whereDate('created_at', '>=', $request->start_date);
        }
        if ($request->has('end_date')) {
            $query->whereDate('created_at', '<=', $request->end_date);
        }
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $sales = $query->latest()->paginate($request->get('per_page', 15));

        return response()->json([
            'summary' => [
                'total_revenue' => (float)Sale::where('created_at', '>=', $this->getStartDate($request->get('range', '7days')))->sum('total'),
                'total_orders' => Sale::where('created_at', '>=', $this->getStartDate($request->get('range', '7days')))->count(),
            ],
            'reports' => $sales
        ]);
    }

    public function exportSales(Request $request)
    {
        $tenant = $this->tenantService->getTenant();
        $startDate = $this->getStartDate($request->get('range', '7days'));
        $sales = Sale::with(['customer'])
            ->where('created_at', '>=', $startDate)
            ->latest()
            ->get();

        $filename = "sales_report_" . date('Ymd_His') . ".csv";
        $headers = [
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$filename",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        $callback = function() use ($sales) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Tanggal', 'Invoice', 'Pelanggan', 'Status', 'Total']);

            foreach ($sales as $sale) {
                fputcsv($file, [
                    $sale->created_at->format('Y-m-d H:i'),
                    $sale->invoice_number,
                    $sale->customer ? $sale->customer->name : 'Walk-in',
                    $sale->status,
                    $sale->total
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportProfitLoss(Request $request)
    {
        $tenant = $this->tenantService->getTenant();
        $startDate = $this->getStartDate($request->get('range', 'month'));
        
        $sales = Sale::where('created_at', '>=', $startDate)->sum('total');
        $cogs = DB::table('retail_sale_items')
            ->join('retail_sales', 'retail_sale_items.sale_id', '=', 'retail_sales.id')
            ->join('retail_products', 'retail_sale_items.product_id', '=', 'retail_products.id')
            ->where('retail_sales.tenant_id', $tenant->id)
            ->where('retail_sales.created_at', '>=', $startDate)
            ->sum(DB::raw('retail_sale_items.quantity * retail_products.cost'));
            
        $expenses = Expense::where('date', '>=', $startDate)
            ->select('category', DB::raw('SUM(amount) as total'))
            ->groupBy('category')
            ->get();

        $filename = "profit_loss_" . date('Ymd_His') . ".csv";
        $headers = [
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$filename",
        ];

        $callback = function() use ($sales, $cogs, $expenses) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Item', 'Total']);
            fputcsv($file, ['Pendapatan (Revenue)', $sales]);
            fputcsv($file, ['HPP (COGS)', $cogs]);
            fputcsv($file, ['Laba Kotor (Gross Profit)', $sales - $cogs]);
            fputcsv($file, ['---', '---']);
            fputcsv($file, ['Biaya Operasional (Expenses)', '']);
            foreach ($expenses as $exp) {
                fputcsv($file, [$exp->category, $exp->total]);
            }
            fputcsv($file, ['Total Biaya', $expenses->sum('total')]);
            fputcsv($file, ['---', '---']);
            fputcsv($file, ['Laba Bersih (Net Profit)', ($sales - $cogs) - $expenses->sum('total')]);
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function getPayablesReceivables(Request $request)
    {
        $tenant = $this->tenantService->getTenant();
        $tenantId = $tenant ? $tenant->id : null;
        $range = $request->get('range', '7days');
        $startDate = $this->getStartDate($range);

        // Receivables (Piutang dari Sales yang belum lunas)
        $receivablesQuery = Sale::where('status', '!=', 'cancelled')
            ->where('created_at', '>=', $startDate)
            ->whereRaw('total > amount_paid');
        
        $totalReceivables = $receivablesQuery->get()->sum(function($sale) {
            return $sale->total - $sale->amount_paid;
        });

        $topDebtors = Sale::with('customer')
            ->where('status', '!=', 'cancelled')
            ->where('created_at', '>=', $startDate)
            ->whereRaw('total > amount_paid')
            ->select('customer_id', DB::raw('SUM(total - amount_paid) as balance'), DB::raw('MAX(created_at) as latest_date'))
            ->groupBy('customer_id')
            ->orderByDesc('balance')
            ->limit(5)
            ->get()
            ->map(function($sale) {
                return [
                    'name' => $sale->customer ? $sale->customer->name : 'Walk-in',
                    'balance' => (float)$sale->balance,
                    'latest_date' => $sale->latest_date ? Carbon::parse($sale->latest_date)->format('Y-m-d') : null
                ];
            });

        // Payables (Hutang ke Supplier dari Purchases yang belum lunas)
        $payablesQuery = Purchase::where('status', '!=', 'cancelled')
            ->where('created_at', '>=', $startDate)
            ->whereRaw('total > amount_paid');

        $totalPayables = $payablesQuery->get()->sum(function($purchase) {
            return $purchase->total - $purchase->amount_paid;
        });

        $topCreditors = Purchase::with('supplier')
            ->where('status', '!=', 'cancelled')
            ->where('created_at', '>=', $startDate)
            ->whereRaw('total > amount_paid')
            ->select('supplier_id', DB::raw('SUM(total - amount_paid) as balance'), DB::raw('MAX(created_at) as latest_date'))
            ->groupBy('supplier_id')
            ->orderByDesc('balance')
            ->limit(5)
            ->get()
            ->map(function($purchase) {
                return [
                    'name' => $purchase->supplier ? $purchase->supplier->name : 'Unknown',
                    'balance' => (float)$purchase->balance,
                    'latest_date' => $purchase->latest_date ? Carbon::parse($purchase->latest_date)->format('Y-m-d') : null
                ];
            });

        return $this->successResponse([
            'receivables' => [
                'total' => (float)$totalReceivables,
                'list' => $topDebtors,
                'count' => $receivablesQuery->count()
            ],
            'payables' => [
                'total' => (float)$totalPayables,
                'list' => $topCreditors,
                'count' => $payablesQuery->count()
            ]
        ]);
    }

    private function getTopProductsData($tenantId, $startDate)
    {
        return DB::table('retail_sale_items')
            ->join('retail_sales', 'retail_sale_items.sale_id', '=', 'retail_sales.id')
            ->join('retail_products', 'retail_sale_items.product_id', '=', 'retail_products.id')
            ->where('retail_sales.tenant_id', $tenantId)
            ->where('retail_sales.created_at', '>=', $startDate)
            ->select(
                'retail_products.name',
                DB::raw('SUM(retail_sale_items.quantity) as total_sold'),
                DB::raw('SUM(retail_sale_items.quantity * retail_sale_items.price) as revenue')
            )
            ->groupBy('retail_products.id', 'retail_products.name')
            ->orderByDesc('revenue')
            ->limit(5)
            ->get();
    }

    private function getStartDate($range)
    {
        return match($range) {
            'today' => Carbon::now()->startOfDay(),
            '7days' => Carbon::now()->subDays(7)->startOfDay(),
            '30days' => Carbon::now()->subDays(30)->startOfDay(),
            'month' => Carbon::now()->startOfMonth(),
            'year' => Carbon::now()->startOfYear(),
            default => Carbon::now()->subDays(7)->startOfDay()
        };
    }

    private function getDaysCount($range)
    {
        return match($range) {
            'today' => 1,
            '7days' => 7,
            '30days' => 30,
            'month' => Carbon::now()->day,
            'year' => 365,
            default => 7
        };
    }

    public function getReceivablesTransactions(Request $request)
    {
        $sales = Sale::with('customer')
            ->where('status', '!=', 'cancelled')
            ->whereRaw('total > amount_paid')
            ->orderByDesc('created_at')
            ->get();

        return $this->successResponse($sales);
    }

    public function getPayablesTransactions(Request $request)
    {
        $purchases = Purchase::with('supplier')
            ->where('status', '!=', 'cancelled')
            ->whereRaw('total > amount_paid')
            ->orderByDesc('created_at')
            ->get();

        return $this->successResponse($purchases);
    }

    public function getRecentPayments(Request $request)
    {
        $payments = \App\Modules\Retail\Models\Payment::with(['paymentable'])
            ->orderByDesc('created_at')
            ->limit(20)
            ->get();

        // Map context for frontend (invoice number and entity name)
        $formatted = $payments->map(function($p) {
            $invoice = '';
            $entity = '';
            $type = '';

            if ($p->paymentable) {
                $invoice = $p->paymentable->invoice_number;
                if ($p->paymentable instanceof Sale) {
                    $entity = $p->paymentable->customer->name ?? 'Walk-in';
                    $type = 'Receivable';
                } elseif ($p->paymentable instanceof Purchase) {
                    $entity = $p->paymentable->supplier->name ?? 'Unknown';
                    $type = 'Payable';
                }
            }

            return [
                'id' => $p->id,
                'date' => $p->date->format('Y-m-d'),
                'amount' => (float)$p->amount,
                'method' => $p->payment_method,
                'type' => $type,
                'invoice' => $invoice,
                'entity' => $entity,
            ];
        });

        return $this->successResponse($formatted);
    }

    public function getNotifications(Request $request)
    {
        $tenant = $this->tenantService->getTenant();
        $tenantId = $tenant ? $tenant->id : null;

        // 1. Low Stock Notifications
        $lowStock = Product::whereColumn('stock', '<=', 'min_stock')
            ->select('id', 'name', 'stock', 'min_stock')
            ->get()
            ->map(function($p) {
                return [
                    'type' => 'low_stock',
                    'title' => 'Stok Menipis',
                    'message' => "Produk {$p->name} tersisa {$p->stock} item",
                    'link' => '/retail/inventory',
                    'severity' => 'warning',
                    'created_at' => now()->toISOString()
                ];
            });

        // 2. Unpaid Receivables (Piutang)
        $receivables = Sale::where('status', '!=', 'cancelled')
            ->whereRaw('total > amount_paid')
            ->with('customer')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get()
            ->map(function($sale) {
                $rem = $sale->total - $sale->amount_paid;
                $name = $sale->customer->name ?? 'Pelanggan Umum';
                return [
                    'type' => 'receivable',
                    'title' => 'Piutang Belum Lunas',
                    'message' => "Tagihan {$sale->invoice_number} dari {$name} kurang Rp " . number_format($rem, 0, ',', '.'),
                    'link' => '/retail/reports/payables-receivables',
                    'severity' => 'info',
                    'created_at' => $sale->created_at->toISOString()
                ];
            });

        // 3. Unpaid Payables (Hutang)
        $payables = Purchase::where('status', '!=', 'cancelled')
            ->whereRaw('total > amount_paid')
            ->with('supplier')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get()
            ->map(function($p) {
                $rem = $p->total - $p->amount_paid;
                return [
                    'type' => 'payable',
                    'title' => 'Hutang Supplier',
                    'message' => "Pembelian {$p->invoice_number} ke {$p->supplier->name} kurang Rp " . number_format($rem, 0, ',', '.'),
                    'link' => '/retail/reports/payables-receivables',
                    'severity' => 'error',
                    'created_at' => $p->created_at->toISOString()
                ];
            });

        // Merge and sort by date
        $notifications = collect($lowStock)
            ->merge($receivables)
            ->merge($payables)
            ->sortByDesc('created_at')
            ->values();

        return $this->successResponse($notifications);
    }
}
