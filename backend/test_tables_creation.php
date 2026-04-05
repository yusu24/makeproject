<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;

$tables = [
    'retail_categories' => function (Blueprint $table) {
        $table->id();
        $table->uuid('tenant_id');
        $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
        $table->string('name');
        $table->string('slug');
        $table->text('description')->nullable();
        $table->enum('status', ['Active', 'Inactive'])->default('Active');
        $table->timestamps();
        $table->unique(['tenant_id', 'slug']);
    },
    'retail_products' => function (Blueprint $table) {
        $table->id();
        $table->uuid('tenant_id');
        $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
        $table->unsignedBigInteger('category_id')->nullable();
        $table->foreign('category_id')->references('id')->on('retail_categories')->nullOnDelete();
        $table->string('name');
        $table->string('sku');
        $table->decimal('price', 15, 2)->default(0);
        $table->timestamps();
    }
];

foreach ($tables as $name => $callback) {
    try {
        echo "Creating $name... ";
        Schema::dropIfExists($name);
        Schema::create($name, $callback);
        echo "DONE\n";
    } catch (\Exception $e) {
        echo "FAILED: " . $e->getMessage() . "\n";
        break;
    }
}
