<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$output = "=== TENANT DATA DIAGNOSTIC REPORT ===\n\n";

try {
    // Get all tenants
    $output .= "TENANTS IN SYSTEM:\n";
    $tenants = DB::table('tenants')->get();
    foreach ($tenants as $t) {
        $output .= "  ID: {$t->id}\n";
        $output .= "  Name: {$t->name}\n";
        $output .= "  Category: {$t->category}\n\n";
    }
    
    // Get retail data counts by tenant
    $output .= "\nRETAIL DATA DISTRIBUTION:\n";
    
    $productCount = DB::table('retail_products')
        ->select('tenant_id', DB::raw('COUNT(*) as count'))
        ->groupBy('tenant_id')
        ->get();
    $output .= "\nProducts by Tenant:\n";
    foreach ($productCount as $row) {
        $tenant = DB::table('tenants')->where('id', $row->tenant_id)->first();
        $output .= "  {$tenant->name}: {$row->count} products\n";
    }
    
    $categoryCount = DB::table('retail_categories')
        ->select('tenant_id', DB::raw('COUNT(*) as count'))
        ->groupBy('tenant_id')
        ->get();
    $output .= "\nCategories by Tenant:\n";
    foreach ($categoryCount as $row) {
        $tenant = DB::table('tenants')->where('id', $row->tenant_id)->first();
        $output .= "  {$tenant->name}: {$row->count} categories\n";
    }
    
    $supplierCount = DB::table('retail_suppliers')
        ->select('tenant_id', DB::raw('COUNT(*) as count'))
        ->groupBy('tenant_id')
        ->get();
    $output .= "\nSuppliers by Tenant:\n";
    foreach ($supplierCount as $row) {
        $tenant = DB::table('tenants')->where('id', $row->tenant_id)->first();
        $output .= "  {$tenant->name}: {$row->count} suppliers\n";
    }
    
    $purchaseCount = DB::table('retail_purchases')
        ->select('tenant_id', DB::raw('COUNT(*) as count'))
        ->groupBy('tenant_id')
        ->get();
    $output .= "\nPurchase Orders by Tenant:\n";
    foreach ($purchaseCount as $row) {
        $tenant = DB::table('tenants')->where('id', $row->tenant_id)->first();
        $output .= "  {$tenant->name}: {$row->count} POs\n";
    }
    
    // Get user-tenant associations
    $output .= "\n\nUSER-TENANT ASSOCIATIONS:\n";
    $users = DB::table('users')->get();
    foreach ($users as $user) {
        $output .= "\nUser: {$user->email}\n";
        $userTenants = DB::table('tenant_users')
            ->join('tenants', 'tenant_users.tenant_id', '=', 'tenants.id')
            ->where('tenant_users.user_id', $user->id)
            ->get(['tenants.id', 'tenants.name', 'tenants.category']);
        
        if ($userTenants->count() > 0) {
            foreach ($userTenants as $t) {
                $output .= "  -> Has access to: {$t->name} ({$t->category}) [ID: {$t->id}]\n";
            }
        } else {
            $output .= "  -> NO TENANT ASSOCIATIONS!\n";
        }
    }
    
    // Save to file
    file_put_contents(__DIR__ . '/tenant_diagnostic.txt', $output);
    echo "Report saved to: tenant_diagnostic.txt\n";
    echo $output;
    
} catch (\Exception $e) {
    $output .= "\nERROR: " . $e->getMessage() . "\n";
    file_put_contents(__DIR__ . '/tenant_diagnostic.txt', $output);
    echo $output;
}
