<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$tables = ['retail_products', 'retail_suppliers', 'retail_categories', 'retail_purchases'];
foreach ($tables as $table) {
    try {
        $count = DB::table($table)->count();
        echo "Table $table: $count rows\n";
    } catch (\Exception $e) {
        echo "Table $table: Error - " . $e->getMessage() . "\n";
    }
}
