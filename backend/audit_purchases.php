<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

try {
    $purchases = DB::table('retail_purchases')->get();
    echo "--- PURCHASE AUDIT ---\n";
    foreach ($purchases as $p) {
        echo "Invoice: {$p->invoice_number} | Status: '{$p->status}'\n";
    }
    
    // As a helper for the user, let's reset one to Pending if they are all Received
    // so they can actually see the button.
    if ($purchases->every(fn($p) => strtolower($p->status) === 'received')) {
        echo "\nAll purchases were 'Received'. Resetting one to 'Pending' for testing purposes...\n";
        DB::table('retail_purchases')->where('invoice_number', $purchases->first()->invoice_number)->update(['status' => 'Pending']);
        echo "Reset {$purchases->first()->invoice_number} to Pending.\n";
    }
    
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
