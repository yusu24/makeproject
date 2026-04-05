<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

try {
    echo "--- RESETTING ALL PURCHASES TO PENDING ---\n";
    
    $updated = DB::table('retail_purchases')->update(['status' => 'Pending']);
    
    echo "Updated {$updated} purchases to Pending status.\n";
    
    $purchases = DB::table('retail_purchases')->get();
    foreach ($purchases as $p) {
        echo "Invoice: {$p->invoice_number} | Status: '{$p->status}'\n";
    }
    
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
