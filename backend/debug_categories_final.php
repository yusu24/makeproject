<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->handle(Illuminate\Http\Request::capture());

use App\Core\Models\User;
use App\Modules\Retail\Models\Category;
use Illuminate\Support\Facades\DB;

$user = User::first();
echo "--- USER INFO ---\n";
echo "User ID: " . ($user->id ?? 'N/A') . "\n";
echo "User Email: " . ($user->email ?? 'N/A') . "\n";
echo "User Tenant ID: " . ($user->tenant_id ?? 'NULL') . "\n";

$pivotTenants = DB::table('tenant_user')->where('user_id', $user->id)->pluck('tenant_id');
echo "User Pivot Tenants: " . implode(', ', $pivotTenants->toArray()) . "\n";

echo "\n--- CATEGORIES INFO ---\n";
$allCats = DB::table('retail_categories')->get();
if ($allCats->isEmpty()) {
    echo "NO CATEGORIES IN DATABASE TABLE 'retail_categories'\n";
} else {
    foreach ($allCats as $cat) {
        echo "ID: {$cat->id} | Name: {$cat->name} | Slug: {$cat->slug} | Tenant: " . ($cat->tenant_id ?? 'NULL') . " | Deleted: " . ($cat->deleted_at ? 'YES' : 'NO') . "\n";
    }
}

echo "\n--- VALIDATION TEST ---\n";
// Simulate the validation check for a specific name if the user tried one
$testName = "Makanan Rakjat"; // Example
$testSlug = \Illuminate\Support\Str::slug($testName);
$exists = DB::table('retail_categories')
    ->where('slug', $testSlug)
    ->where('tenant_id', $user->tenant_id)
    ->exists();
echo "Test Slug [{$testSlug}] exists for Tenant [{$user->tenant_id}]: " . ($exists ? "YES" : "NO") . "\n";
