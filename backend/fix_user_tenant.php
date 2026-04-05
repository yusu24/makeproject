<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Carbon\Carbon;

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$email = 'needleproject240696@gmail.com';
$user = DB::table('users')->where('email', $email)->first();
$targetTenantId = '9e54a652-944a-4a21-9860-29368d6d6318'; // The one with sales

if (!$user) {
    echo "User not found!\n";
    exit(1);
}

echo "Switching user {$user->email} to tenant {$targetTenantId}...\n";

// Delete existing links for this user to avoid confusion (or just update)
DB::table('tenant_users')->where('user_id', $user->id)->delete();

// Insert new link
DB::table('tenant_users')->insert([
    'id' => Str::uuid()->toString(),
    'tenant_id' => $targetTenantId,
    'user_id' => $user->id,
    'role_in_tenant' => 'owner',
    'created_at' => Carbon::now(),
    'updated_at' => Carbon::now(),
]);

echo "User linked to correct tenant successfully.\n";
