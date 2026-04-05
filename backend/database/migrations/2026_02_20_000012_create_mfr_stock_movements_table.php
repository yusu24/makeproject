<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('mfr_stock_movements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->index();
            $table->enum('item_type', ['raw_material', 'finished_product']);
            $table->uuid('item_id'); // raw_material_id or finished_product_id
            $table->enum('movement_type', ['purchase_in', 'wo_consume', 'wo_produce', 'sale_out', 'adjustment']);
            $table->string('reference_type')->nullable(); // MfrWorkOrder, MfrPurchaseOrder, etc.
            $table->uuid('reference_id')->nullable();
            $table->decimal('qty', 15, 4); // positive = in, negative = out
            $table->decimal('unit_cost', 15, 2)->default(0);
            $table->decimal('stock_after', 15, 4)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mfr_stock_movements');
    }
};
