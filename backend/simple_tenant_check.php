<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

try {
    echo "TENANTS:\n";
    $tenants = DB::table('tenants')->get(['id', 'name', 'category']);
    foreach ($tenants as $t) {
        echo "  {$t->id} | {$t->name} | {$t->category}\n";
    }
    
    echo "\nPRODUCTS:\n";
    $products = DB::table('retail_products')->get(['id', 'tenant_id', 'name']);
    foreach ($products as $p) {
        echo "  Tenant: {$p->tenant_id} | Product: {$p->name}\n";
    }
    
    echo "\nCATEGORIES:\n";
    $categories = DB::table('retail_categories')->get(['id', 'tenant_id', 'name']);
    foreach ($categories as $c) {
        echo "  Tenant: {$c->tenant_id} | Category: {$c->name}\n";
    }
    
    echo "\nSUPPLIERS:\n";
    $suppliers = DB::table('retail_suppliers')->get(['id', 'tenant_id', 'name']);
    foreach ($suppliers as $s) {
        echo "  Tenant: {$s->tenant_id} | Supplier: {$s->name}\n";
    }
    
    echo "\nPURCHASES:\n";
    $purchases = DB::table('retail_purchases')->get(['id', 'tenant_id', 'invoice_number', 'status']);
    foreach ($purchases as $p) {
        echo "  Tenant: {$p->tenant_id} | PO: {$p->invoice_number} | Status: {$p->status}\n";
    }
    
    echo "\nUSERS & THEIR TENANTS:\n";
    $users = DB::table('users')->get(['id', 'email']);
    foreach ($users as $user) {
        echo "  User: {$user->email}\n";
        $userTenants = DB::table('tenant_users')
            ->join('tenants', 'tenant_users.tenant_id', '=', 'tenants.id')
            ->where('tenant_users.user_id', $user->id)
            ->get(['tenants.id', 'tenants.name']);
        foreach ($userTenants as $t) {
            echo "    -> Tenant: {$t->name} ({$t->id})\n";
        }
    }
    
} catch (\Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
