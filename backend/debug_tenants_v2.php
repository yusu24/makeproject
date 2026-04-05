<?php

use Illuminate\Support\Facades\DB;

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$tenants = DB::table('tenants')->select('id', 'name', 'owner_id', 'created_at')->get();
echo json_encode($tenants, JSON_PRETTY_PRINT);

echo "\n\nSales Data Tenant IDs:\n";
$salesTenants = DB::table('retail_sales')->distinct()->pluck('tenant_id');
echo json_encode($salesTenants, JSON_PRETTY_PRINT);

echo "\n\nUser Links:\n";
$links = DB::table('tenant_users')
    ->join('users', 'tenant_users.user_id', '=', 'users.id')
    ->join('tenants', 'tenant_users.tenant_id', '=', 'tenants.id')
    ->select('users.email', 'tenants.name', 'tenants.id as tenant_id')
    ->get();
echo json_encode($links, JSON_PRETTY_PRINT);
