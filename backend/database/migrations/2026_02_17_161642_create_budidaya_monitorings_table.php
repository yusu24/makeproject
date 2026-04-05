<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('budidaya_monitorings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->constrained('tenants')->onDelete('cascade');
            $table->foreignUuid('cycle_id')->constrained('budidaya_cycles')->onDelete('cascade');
            $table->date('date');
            $table->decimal('feed_quantity', 10, 2)->default(0);
            $table->foreignUuid('feed_product_id')->nullable()->constrained('budidaya_products')->onDelete('set null');
            $table->integer('mortality')->default(0);
            $table->decimal('average_weight', 10, 2)->nullable(); // current average weight in grams
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('budidaya_monitorings');
    }
};
