<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;

try {
    echo "Dropping tables if exist...\n";
    Schema::dropIfExists('retail_purchases');
    Schema::dropIfExists('retail_suppliers');

    echo "Creating retail_suppliers...\n";
    Schema::create('retail_suppliers', function (Blueprint $table) {
        $table->id();
        $table->string('name');
    });

    echo "Describing retail_suppliers:\n";
    $res = DB::select("DESCRIBE retail_suppliers");
    print_r($res);

    echo "Creating retail_purchases...\n";
    Schema::create('retail_purchases', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('supplier_id')->nullable();
    });

    echo "Describing retail_purchases:\n";
    $res = DB::select("DESCRIBE retail_purchases");
    print_r($res);

    echo "Attempting to add foreign key...\n";
    Schema::table('retail_purchases', function (Blueprint $table) {
        $table->foreign('supplier_id')->references('id')->on('retail_suppliers')->onDelete('set null');
    });
    echo "SUCCESS!\n";

} catch (\Exception $e) {
    echo "FAILED: " . $e->getMessage() . "\n";
}
