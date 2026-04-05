<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('mfr_bom_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('bom_id');
            $table->uuid('raw_material_id');
            $table->decimal('qty_per_unit', 15, 4);
            $table->decimal('unit_cost', 15, 2)->default(0); // snapshot of last_purchase_price
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mfr_bom_items');
    }
};
