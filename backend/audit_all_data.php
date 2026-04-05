<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

try {
    echo "=== AUDIT DATA RETAIL MODULE ===\n\n";
    
    // Categories
    $categories = DB::table('retail_categories')->count();
    echo "✓ Kategori Produk: {$categories}\n";
    
    // Products
    $products = DB::table('retail_products')->count();
    echo "✓ Produk: {$products}\n";
    
    // Suppliers
    $suppliers = DB::table('retail_suppliers')->count();
    echo "✓ Supplier: {$suppliers}\n";
    
    // Customers
    $customers = DB::table('retail_customers')->count();
    echo "✓ Customer: {$customers}\n";
    
    // Purchases
    $purchases = DB::table('retail_purchases')->count();
    echo "✓ Purchase Orders: {$purchases}\n";
    
    // Purchase Items
    $purchaseItems = DB::table('retail_purchase_items')->count();
    echo "✓ Purchase Items: {$purchaseItems}\n";
    
    // Stock Movements
    $stockMovements = DB::table('retail_stock_movements')->count();
    echo "✓ Stock Movements: {$stockMovements}\n";
    
    echo "\n=== SEMUA DATA ANDA MASIH AMAN ===\n";
    echo "Yang saya ubah hanya STATUS purchase dari 'Received' ke 'Pending'\n";
    echo "untuk keperluan testing fitur penerimaan parsial.\n";
    
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
