<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

try {
    $tenant = DB::table('tenants')->where('category', 'retail')->first();
    $tenantId = $tenant->id;
    
    echo "TENANT: {$tenant->name}\n\n";
    
    // Check sales count
    $salesCount = DB::table('retail_sales')->where('tenant_id', $tenantId)->count();
    echo "Total Sales: {$salesCount}\n";
    
    if ($salesCount > 0) {
        // Get total revenue
        $totalRevenue = DB::table('retail_sales')
            ->where('tenant_id', $tenantId)
            ->sum('total');
        echo "Total Revenue: Rp " . number_format($totalRevenue, 0, ',', '.') . "\n";
        
        // Get sales from last 7 days
        $startDate = Carbon::now()->subDays(7);
        $recent = DB::table('retail_sales')
            ->where('tenant_id', $tenantId)
            ->where('created_at', '>=', $startDate)
            ->get();
        
        echo "\nSales in last 7 days: {$recent->count()}\n";
        foreach ($recent as $sale) {
            echo "  - {$sale->invoice_number}: Rp " . number_format($sale->total, 0, ',', '.') . " ({$sale->created_at})\n";
        }
        
        // Test top products query
        echo "\n--- TOP PRODUCTS ---\n";
        $topProducts = DB::table('retail_sale_items')
            ->join('retail_sales', 'retail_sale_items.sale_id', '=', 'retail_sales.id')
            ->join('retail_products', 'retail_sale_items.product_id', '=', 'retail_products.id')
            ->where('retail_sales.tenant_id', $tenantId)
            ->select(
                'retail_products.name',
                DB::raw('SUM(retail_sale_items.quantity) as total_sold'),
                DB::raw('SUM(retail_sale_items.quantity * retail_sale_items.price) as total_revenue')
            )
            ->groupBy('retail_products.id', 'retail_products.name')
            ->orderByDesc('total_revenue')
            ->limit(5)
            ->get();
        
        foreach ($topProducts as $product) {
            echo "{$product->name}: {$product->total_sold} sold, Rp " . number_format($product->total_revenue, 0, ',', '.') . "\n";
        }
    } else {
        echo "NO SALES DATA FOUND!\n";
    }
    
} catch (\Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
