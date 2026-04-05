<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

try {
    echo "=== TENANT & DATA ANALYSIS ===\n\n";
    
    // List all tenants
    echo "--- TENANTS ---\n";
    $tenants = DB::table('tenants')->get();
    foreach ($tenants as $tenant) {
        echo "ID: {$tenant->id} | Name: {$tenant->name} | Category: {$tenant->category}\n";
    }
    
    echo "\n--- RETAIL DATA BY TENANT ---\n";
    
    // Check products by tenant
    $productsByTenant = DB::table('retail_products')
        ->select('tenant_id', DB::raw('COUNT(*) as count'))
        ->groupBy('tenant_id')
        ->get();
    
    echo "\nProduk per Tenant:\n";
    foreach ($productsByTenant as $row) {
        $tenantName = DB::table('tenants')->where('id', $row->tenant_id)->value('name');
        echo "  Tenant: {$tenantName} ({$row->tenant_id}) → {$row->count} produk\n";
    }
    
    // Check categories by tenant
    $categoriesByTenant = DB::table('retail_categories')
        ->select('tenant_id', DB::raw('COUNT(*) as count'))
        ->groupBy('tenant_id')
        ->get();
    
    echo "\nKategori per Tenant:\n";
    foreach ($categoriesByTenant as $row) {
        $tenantName = DB::table('tenants')->where('id', $row->tenant_id)->value('name');
        echo "  Tenant: {$tenantName} ({$row->tenant_id}) → {$row->count} kategori\n";
    }
    
    // Check suppliers by tenant
    $suppliersByTenant = DB::table('retail_suppliers')
        ->select('tenant_id', DB::raw('COUNT(*) as count'))
        ->groupBy('tenant_id')
        ->get();
    
    echo "\nSupplier per Tenant:\n";
    foreach ($suppliersByTenant as $row) {
        $tenantName = DB::table('tenants')->where('id', $row->tenant_id)->value('name');
        echo "  Tenant: {$tenantName} ({$row->tenant_id}) → {$row->count} supplier\n";
    }
    
    // Check purchases by tenant
    $purchasesByTenant = DB::table('retail_purchases')
        ->select('tenant_id', DB::raw('COUNT(*) as count'))
        ->groupBy('tenant_id')
        ->get();
    
    echo "\nPurchase Orders per Tenant:\n";
    foreach ($purchasesByTenant as $row) {
        $tenantName = DB::table('tenants')->where('id', $row->tenant_id)->value('name');
        echo "  Tenant: {$tenantName} ({$row->tenant_id}) → {$row->count} PO\n";
    }
    
    echo "\n--- USER LOGIN INFO ---\n";
    $users = DB::table('users')->get();
    foreach ($users as $user) {
        echo "User: {$user->email}\n";
        $tenantUsers = DB::table('tenant_users')->where('user_id', $user->id)->get();
        foreach ($tenantUsers as $tu) {
            $tenant = DB::table('tenants')->where('id', $tu->tenant_id)->first();
            echo "  → Tenant: {$tenant->name} (ID: {$tenant->id})\n";
        }
    }
    
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
}
