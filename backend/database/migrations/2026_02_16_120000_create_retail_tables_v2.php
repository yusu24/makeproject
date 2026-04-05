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
        // 1. Categories
        Schema::create('retail_categories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('name');
            $table->string('slug');
            $table->text('description')->nullable();
            $table->enum('status', ['ACTIVE', 'INACTIVE'])->default('ACTIVE');
            $table->timestamps();
            $table->softDeletes();
            
            $table->unique(['tenant_id', 'slug']);
        });

        // 2. Products
        Schema::create('retail_products', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('category_id')->nullable();
            $table->string('name');
            $table->string('sku');
            $table->string('barcode')->nullable();
            $table->text('description')->nullable();
            $table->decimal('price', 15, 2)->default(0);
            $table->decimal('cost', 15, 2)->default(0);
            $table->integer('stock')->default(0);
            $table->integer('min_stock')->default(5);
            $table->string('unit')->default('Pcs');
            $table->string('image')->nullable();
            $table->enum('status', ['ACTIVE', 'INACTIVE', 'DRAFT', 'ARCHIVED'])->default('ACTIVE');
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'sku']);
            $table->index(['tenant_id', 'barcode']);
        });

        // 3. Customers
        Schema::create('retail_customers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('name');
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        // 4. Suppliers
        Schema::create('retail_suppliers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('name');
            $table->string('contact')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->enum('status', ['ACTIVE', 'INACTIVE'])->default('ACTIVE');
            $table->timestamps();
            $table->softDeletes();
        });

        // 5. Sales (POS Transactions)
        Schema::create('retail_sales', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('invoice_number');
            $table->uuid('customer_id')->nullable();
            $table->uuid('user_id')->nullable();
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('discount', 15, 2)->default(0);
            $table->decimal('tax', 15, 2)->default(0);
            $table->decimal('total', 15, 2)->default(0);
            $table->string('payment_method')->default('Cash');
            $table->decimal('amount_paid', 15, 2)->default(0);
            $table->decimal('change', 15, 2)->default(0);
            $table->enum('status', ['COMPLETED', 'PENDING', 'CANCELLED'])->default('COMPLETED');
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'invoice_number']);
        });

        // 6. Sale Items
        Schema::create('retail_sale_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('sale_id');
            $table->uuid('product_id')->nullable();
            $table->string('product_name');
            $table->integer('quantity');
            $table->decimal('price', 15, 2);
            $table->decimal('cost', 15, 2)->default(0);
            $table->decimal('subtotal', 15, 2);
            $table->timestamps();
        });

        // 7. Purchases (Restocking)
        Schema::create('retail_purchases', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('supplier_id')->nullable();
            $table->string('invoice_number')->nullable();
            $table->decimal('total', 15, 2)->default(0);
            $table->enum('status', ['RECEIVED', 'PENDING', 'CANCELLED'])->default('RECEIVED');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        // 8. Purchase Items
        Schema::create('retail_purchase_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('purchase_id');
            $table->uuid('product_id')->nullable();
            $table->integer('quantity');
            $table->decimal('cost', 15, 2); 
            $table->decimal('subtotal', 15, 2);
            $table->timestamps();
        });

        // 9. Stock Movements (Log)
        Schema::create('retail_stock_movements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('product_id');
            $table->enum('type', ['in', 'out', 'adjustment']);
            $table->integer('quantity'); 
            $table->string('reference_type')->nullable();
            $table->uuid('reference_id')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('retail_stock_movements');
        Schema::dropIfExists('retail_purchase_items');
        Schema::dropIfExists('retail_purchases');
        Schema::dropIfExists('retail_sale_items');
        Schema::dropIfExists('retail_sales');
        Schema::dropIfExists('retail_suppliers');
        Schema::dropIfExists('retail_customers');
        Schema::dropIfExists('retail_products');
        Schema::dropIfExists('retail_categories');
    }
};
