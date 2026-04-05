<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->handle(Illuminate\Http\Request::capture());

use App\Core\Models\User;
use Illuminate\Support\Facades\DB;

$tenantId = DB::table('retail_categories')->value('tenant_id');

if (!$tenantId) {
    echo "No categories found to derive tenant.\n";
    exit;
}

echo "Standardizing users to Tenant: $tenantId\n";

User::query()->update(['tenant_id' => $tenantId]);

// Also check and fix tenant_user pivot
$users = User::all();
foreach ($users as $user) {
    if (!DB::table('tenant_user')->where('user_id', $user->id)->where('tenant_id', $tenantId)->exists()) {
        DB::table('tenant_user')->insert([
            'user_id' => $user->id,
            'tenant_id' => $tenantId,
            'role' => 'owner',
            'created_at' => now(),
            'updated_at' => now()
        ]);
        echo "Added pivot for user: {$user->email}\n";
    }
}

echo "Done.\n";
