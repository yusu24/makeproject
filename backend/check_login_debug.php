<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

try {
    $email = 'needleproject240696@gmail.com';
    $user = DB::table('users')->where('email', $email)->first();
    
    if ($user) {
        echo "USER FOUND:\n";
        echo "Email: " . $user->email . "\n";
        echo "ID: " . $user->id . "\n";
        echo "Role: " . $user->role . "\n";
        
        $pass = 'Aku242904@';
        if (Hash::check($pass, $user->password)) {
            echo "PASSWORD VERIFIED: YES\n";
        } else {
            echo "PASSWORD VERIFIED: NO\n";
        }
    } else {
        echo "USER NOT FOUND: $email\n";
    }

    echo "\nALL USERS IN DB:\n";
    $all = DB::table('users')->get();
    foreach ($all as $u) {
        echo "- {$u->email} ({$u->role})\n";
    }

} catch (\Exception $e) {
    echo "FAILED: " . $e->getMessage() . "\n";
}
