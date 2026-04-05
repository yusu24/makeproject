<?php

use App\Core\Models\User;

$user = User::where('email', 'needleproject240696@gmail.com')->first();
if (!$user) {
    echo "User not found.\n";
    exit;
}

echo "User found: {$user->name} ({$user->id})\n";
$user->load('tenants');

if ($user->tenants->isEmpty()) {
    echo "No tenants linked to this user.\n";
} else {
    echo "User has " . $user->tenants->count() . " tenant(s).\n";
    foreach ($user->tenants as $tenant) {
        echo "- Tenant: {$tenant->name} (ID: {$tenant->id})\n";
    }
}
