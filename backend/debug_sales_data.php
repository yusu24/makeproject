<?php

use Illuminate\Support\Facades\DB;

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$users = DB::table('users')->select('id', 'email')->get();
$tenantUsers = DB::table('tenant_users')->select('user_id', 'tenant_id')->get();

echo "USERS:\n";
foreach ($users as $user) {
    if (strpos($user->email, 'needle') !== false) {
        echo "ID: [" . $user->id . "] Email: [" . $user->email . "]\n";
        // Check length
        echo "Length: " . strlen($user->id) . "\n";
    }
}

echo "\nTENANT_USERS:\n";
foreach ($tenantUsers as $tu) {
    echo "User ID: [" . $tu->user_id . "] Tenant ID: [" . $tu->tenant_id . "]\n";
    echo "Length: " . strlen($tu->user_id) . "\n";
}
