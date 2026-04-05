<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Stock Adjustments
        Schema::create('retail_stock_adjustments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('product_id');
            $table->enum('type', ['OPNAME', 'ADJUSTMENT']);
            $table->integer('system_stock');
            $table->integer('physical_stock');
            $table->integer('difference'); // physical - system
            $table->text('notes')->nullable();
            $table->uuid('created_by')->nullable();
            $table->timestamps();

            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
            $table->foreign('product_id')->references('id')->on('retail_products')->onDelete('cascade');
        });

        // Sale Returns
        Schema::create('retail_sale_returns', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('sale_id');
            $table->decimal('total_refund', 15, 2);
            $table->string('refund_method')->default('Cash'); // Cash, Store Credit
            $table->text('reason')->nullable();
            $table->uuid('created_by')->nullable();
            $table->timestamps();

            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
            $table->foreign('sale_id')->references('id')->on('retail_sales')->onDelete('cascade');
        });

        // Sale Return Items
        Schema::create('retail_sale_return_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('sale_return_id');
            $table->uuid('product_id');
            $table->integer('quantity');
            $table->decimal('price', 15, 2);
            $table->decimal('subtotal', 15, 2);
            $table->timestamps();

            $table->foreign('sale_return_id')->references('id')->on('retail_sale_returns')->onDelete('cascade');
            $table->foreign('product_id')->references('id')->on('retail_products')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('retail_sale_return_items');
        Schema::dropIfExists('retail_sale_returns');
        Schema::dropIfExists('retail_stock_adjustments');
    }
};
