<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

try {
    echo "TABLES INFO:\n";
    $tables = DB::select("SELECT TABLE_NAME, ENGINE, TABLE_COLLATION FROM information_schema.TABLES WHERE TABLE_SCHEMA = 'makeproject'");
    foreach ($tables as $t) {
        echo "Table: {$t->TABLE_NAME}, Engine: {$t->ENGINE}, Collation: {$t->TABLE_COLLATION}\n";
    }

    echo "\nCOLUMN COLLATIONS (tenants):\n";
    $cols = DB::select("SHOW FULL COLUMNS FROM tenants");
    foreach ($cols as $c) {
        echo "Col: {$c->Field}, Type: {$c->Type}, Collation: {$c->Collation}\n";
    }

} catch (\Exception $e) {
    echo "FAILED: " . $e->getMessage() . "\n";
}
