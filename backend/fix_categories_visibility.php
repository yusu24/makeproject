<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->handle(Illuminate\Http\Request::capture());

use App\Core\Models\User;
use App\Core\Models\Tenant;
use Illuminate\Support\Facades\DB;

// Get the first tenant that has categories
$tenantId = DB::table('retail_categories')->value('tenant_id');

if (!$tenantId) {
    echo "No categories found to derive tenant from.\n";
    exit;
}

$tenant = Tenant::find($tenantId);
$user = User::first();

if (!$user || !$tenant) {
    echo "User or Tenant not found.\n";
    exit;
}

echo "Standardizing User [{$user->email}] to Tenant [{$tenant->name} ({$tenant->id})]\n";

// 1. Update direct tenant_id
$user->tenant_id = $tenant->id;
$user->save();

// 2. Ensure pivot table association exist
if (!DB::table('tenant_user')->where('user_id', $user->id)->where('tenant_id', $tenant->id)->exists()) {
    DB::table('tenant_user')->insert([
        'user_id' => $user->id,
        'tenant_id' => $tenant->id,
        'role' => 'owner',
        'created_at' => now(),
        'updated_at' => now()
    ]);
    echo "Added pivot table association.\n";
} else {
    echo "Pivot association already exists.\n";
}

echo "Done. Please refresh the categories page.\n";
