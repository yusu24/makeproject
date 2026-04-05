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
        // Add indexes to retail_sales table
        Schema::table('retail_sales', function (Blueprint $table) {
            // Composite index for tenant and date filtering (most common query pattern)
            $table->index(['tenant_id', 'created_at'], 'idx_sales_tenant_created');
            
            // Index for status filtering
            $table->index('status', 'idx_sales_status');
            
            // Index for customer lookups
            $table->index('customer_id', 'idx_sales_customer');
        });

        // Add indexes to retail_sale_items table
        Schema::table('retail_sale_items', function (Blueprint $table) {
            // Index for product aggregations
            $table->index('product_id', 'idx_sale_items_product');
            
            // Index for sale lookups (foreign key)
            $table->index('sale_id', 'idx_sale_items_sale');
        });

        // Add indexes to retail_products table
        Schema::table('retail_products', function (Blueprint $table) {
            // Index for category filtering
            $table->index('category_id', 'idx_products_category');
            
            // Index for tenant filtering
            $table->index('tenant_id', 'idx_products_tenant');
            
            // Composite index for tenant and category
            $table->index(['tenant_id', 'category_id'], 'idx_products_tenant_category');
        });

        // Add indexes to retail_purchases table
        Schema::table('retail_purchases', function (Blueprint $table) {
            // Composite index for tenant and date
            $table->index(['tenant_id', 'created_at'], 'idx_purchases_tenant_created');
            
            // Index for status filtering
            $table->index('status', 'idx_purchases_status');
            
            // Index for supplier lookups
            $table->index('supplier_id', 'idx_purchases_supplier');
        });

        // Add indexes to retail_stock_movements table
        Schema::table('retail_stock_movements', function (Blueprint $table) {
            // Index for product lookups
            $table->index('product_id', 'idx_stock_movements_product');
            
            // Composite index for tenant and date
            $table->index(['tenant_id', 'created_at'], 'idx_stock_movements_tenant_created');
            
            // Index for type filtering
            $table->index('type', 'idx_stock_movements_type');
        });

        // Add indexes to retail_categories table
        Schema::table('retail_categories', function (Blueprint $table) {
            // Index for tenant filtering
            $table->index('tenant_id', 'idx_categories_tenant');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('retail_sales', function (Blueprint $table) {
            $table->dropIndex('idx_sales_tenant_created');
            $table->dropIndex('idx_sales_status');
            $table->dropIndex('idx_sales_customer');
        });

        Schema::table('retail_sale_items', function (Blueprint $table) {
            $table->dropIndex('idx_sale_items_product');
            $table->dropIndex('idx_sale_items_sale');
        });

        Schema::table('retail_products', function (Blueprint $table) {
            $table->dropIndex('idx_products_category');
            $table->dropIndex('idx_products_tenant');
            $table->dropIndex('idx_products_tenant_category');
        });

        Schema::table('retail_purchases', function (Blueprint $table) {
            $table->dropIndex('idx_purchases_tenant_created');
            $table->dropIndex('idx_purchases_status');
            $table->dropIndex('idx_purchases_supplier');
        });

        Schema::table('retail_stock_movements', function (Blueprint $table) {
            $table->dropIndex('idx_stock_movements_product');
            $table->dropIndex('idx_stock_movements_tenant_created');
            $table->dropIndex('idx_stock_movements_type');
        });

        Schema::table('retail_categories', function (Blueprint $table) {
            $table->dropIndex('idx_categories_tenant');
        });
    }
};
