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
        Schema::create('budidaya_water_qualities', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->constrained('tenants')->onDelete('cascade');
            $table->foreignUuid('cycle_id')->constrained('budidaya_cycles')->onDelete('cascade');
            $table->date('date');
            $table->decimal('ph', 4, 2)->nullable();
            $table->decimal('temperature', 4, 1)->nullable();
            $table->decimal('do', 4, 2)->nullable(); // Dissolved Oxygen
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('budidaya_water_qualities');
    }
};
