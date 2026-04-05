<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;

try {
    echo "Disabling FK checks...\n";
    DB::statement('SET FOREIGN_KEY_CHECKS=0');
    echo "Dropping tables...\n";
    Schema::dropIfExists('retail_purchases');
    Schema::dropIfExists('retail_suppliers');
    Schema::dropIfExists('tenants');

    echo "Creating tenants...\n";
    Schema::create('tenants', function (Blueprint $table) {
        $table->uuid('id')->primary();
        $table->timestamps();
    });

    echo "Creating retail_suppliers...\n";
    Schema::create('retail_suppliers', function (Blueprint $table) {
        $table->id();
        $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
        $table->string('name');
        $table->string('contact')->nullable();
        $table->timestamps();
    });

    echo "Creating retail_purchases...\n";
    Schema::create('retail_purchases', function (Blueprint $table) {
        $table->id();
        $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
        $table->foreignId('supplier_id')->nullable()->constrained('retail_suppliers')->nullOnDelete();
        $table->timestamps();
    });

    echo "Enabling FK checks...\n";
    DB::statement('SET FOREIGN_KEY_CHECKS=1');
    echo "SUCCESS!\n";

} catch (\Exception $e) {
    echo "Enabling FK checks after failure...\n";
    DB::statement('SET FOREIGN_KEY_CHECKS=1');
    echo "FAILED: " . $e->getMessage() . "\n";
    if ($e->getPrevious()) {
         echo "PREVIOUS: " . $e->getPrevious()->getMessage() . "\n";
    }
}
