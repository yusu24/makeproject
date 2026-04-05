<?php

use Illuminate\Support\Facades\DB;

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$email = 'needleproject240696@gmail.com';
$user = DB::table('users')->where('email', $email)->first();

echo "User: {$user->email} ({$user->id})\n";

// Get user's tenants (should be one now)
$userTenants = DB::table('tenant_users')->where('user_id', $user->id)->pluck('tenant_id');
echo "User Tenant IDs: " . json_encode($userTenants) . "\n";

$targetTenantId = $userTenants->first();

if (!$targetTenantId) {
    echo "User has no linked tenants!\n";
    exit;
}

echo "Target Tenant: $targetTenantId\n";

echo "\n--- Retail Sales ---\n";
$sales = DB::table('retail_sales')->where('tenant_id', $targetTenantId)->get();
echo "Count: " . $sales->count() . "\n";
foreach ($sales as $sale) {
    echo "ID: {$sale->id} | Total: {$sale->total} | Created: {$sale->created_at} | Status: {$sale->status}\n";
}

echo "\n--- Retail Purchases ---\n";
$purchases = DB::table('retail_purchases')->where('tenant_id', $targetTenantId)->get();
echo "Count: " . $purchases->count() . "\n";
foreach ($purchases as $purchase) {
    echo "ID: {$purchase->id} | Total: {$purchase->total} | Created: {$purchase->created_at} | Status: {$purchase->status}\n";
}
