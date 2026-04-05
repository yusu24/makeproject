<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

try {
    echo "=== CHECKING SALES DATA ===\n\n";
    
    // Get tenant
    $tenant = DB::table('tenants')->where('category', 'retail')->first();
    echo "Tenant: {$tenant->name} (ID: {$tenant->id})\n\n";
    
    // Check sales
    echo "--- SALES ---\n";
    $sales = DB::table('retail_sales')
        ->where('tenant_id', $tenant->id)
        ->get();
    
    echo "Total Sales Records: " . $sales->count() . "\n";
    
    if ($sales->count() > 0) {
        foreach ($sales as $sale) {
            echo "\nSale ID: {$sale->id}\n";
            echo "  Invoice: {$sale->invoice_number}\n";
            echo "  Total: Rp " . number_format($sale->total, 0, ',', '.') . "\n";
            echo "  Date: {$sale->created_at}\n";
            
            // Get sale items
            $items = DB::table('retail_sale_items')
                ->where('sale_id', $sale->id)
                ->get();
            
            echo "  Items: {$items->count()}\n";
            foreach ($items as $item) {
                $product = DB::table('retail_products')->where('id', $item->product_id)->first();
                echo "    - {$product->name}: {$item->quantity} x Rp " . number_format($item->price, 0, ',', '.') . "\n";
            }
        }
    } else {
        echo "No sales found!\n";
    }
    
    // Check if sales table exists
    echo "\n--- TABLE CHECK ---\n";
    $tables = DB::select("SHOW TABLES LIKE 'retail_sales'");
    echo "retail_sales table exists: " . (count($tables) > 0 ? "YES" : "NO") . "\n";
    
    $tables = DB::select("SHOW TABLES LIKE 'retail_sale_items'");
    echo "retail_sale_items table exists: " . (count($tables) > 0 ? "YES" : "NO") . "\n";
    
} catch (\Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
}
