<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

echo "Disabling foreign key checks...\n";
DB::statement('SET FOREIGN_KEY_CHECKS = 0');

$tables = DB::select('SHOW TABLES');
$database = DB::getDatabaseName();
$columnName = "Tables_in_" . $database;

foreach ($tables as $table) {
    $tableName = $table->$columnName;
    echo "Dropping table $tableName...\n";
    Schema::dropIfExists($tableName);
}

echo "Enabling foreign key checks...\n";
DB::statement('SET FOREIGN_KEY_CHECKS = 1');
echo "DONE\n";
