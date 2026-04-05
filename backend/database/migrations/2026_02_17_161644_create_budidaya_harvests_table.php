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
        Schema::create('budidaya_harvests', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->constrained('tenants')->onDelete('cascade');
            $table->foreignUuid('cycle_id')->constrained('budidaya_cycles')->onDelete('cascade');
            $table->date('date');
            $table->integer('quantity');
            $table->decimal('weight', 15, 2); // total weight in kg
            $table->decimal('price_per_kg', 15, 2);
            $table->decimal('total_revenue', 15, 2);
            $table->string('buyer_name')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('budidaya_harvests');
    }
};
