<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$tables = DB::select("SHOW TABLE STATUS LIKE 'retail_%'");
foreach ($tables as $table) {
    echo "Table: {$table->Name}, Engine: {$table->Engine}, Collation: {$table->Collation}\n";
}
echo "--- Tenants ---\n";
$tenants = DB::select("SHOW TABLE STATUS LIKE 'tenants'");
foreach ($tenants as $table) {
    echo "Table: {$table->Name}, Engine: {$table->Engine}, Collation: {$table->Collation}\n";
}
