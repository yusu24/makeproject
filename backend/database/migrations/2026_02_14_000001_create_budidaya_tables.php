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
        // 1. Production Cycles
        if (!Schema::hasTable('budidaya_production_cycles')) {
            Schema::create('budidaya_production_cycles', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('tenant_id');
                $table->string('name');
                $table->enum('type', ['fish', 'chicken']);
                $table->date('start_date');
                $table->date('estimated_harvest_date')->nullable();
                $table->enum('status', ['active', 'harvested', 'closed'])->default('active');
                $table->integer('total_initial_stock')->default(0);
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
            });
        }

        // 2. Stock Entries (Bibit Awal)
        if (!Schema::hasTable('budidaya_stock_entries')) {
            Schema::create('budidaya_stock_entries', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('tenant_id');
                $table->uuid('production_cycle_id');
                $table->integer('quantity');
                $table->decimal('average_weight', 10, 2)->nullable(); // grams
                $table->decimal('purchase_price', 15, 2);
                $table->string('supplier')->nullable();
                $table->date('purchase_date');
                $table->timestamps();

                $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
                $table->foreign('production_cycle_id')->references('id')->on('budidaya_production_cycles')->onDelete('cascade');
            });
        }

        // 3. Feed Logs (Pakan)
        if (!Schema::hasTable('budidaya_feed_logs')) {
            Schema::create('budidaya_feed_logs', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('tenant_id');
                $table->uuid('production_cycle_id');
                $table->string('feed_name');
                $table->decimal('quantity_kg', 10, 2);
                $table->decimal('cost', 15, 2)->default(0);
                $table->date('feed_date');
                $table->timestamps();

                $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
                $table->foreign('production_cycle_id')->references('id')->on('budidaya_production_cycles')->onDelete('cascade');
            });
        }

        // 4. Health Logs (Obat/Vaksin)
        if (!Schema::hasTable('budidaya_health_logs')) {
            Schema::create('budidaya_health_logs', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('tenant_id');
                $table->uuid('production_cycle_id');
                $table->string('treatment_name');
                $table->decimal('cost', 15, 2)->default(0);
                $table->date('treatment_date');
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
                $table->foreign('production_cycle_id')->references('id')->on('budidaya_production_cycles')->onDelete('cascade');
            });
        }

        // 5. Mortality Logs (Kematian)
        if (!Schema::hasTable('budidaya_mortality_logs')) {
            Schema::create('budidaya_mortality_logs', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('tenant_id');
                $table->uuid('production_cycle_id');
                $table->integer('quantity');
                $table->string('reason')->nullable();
                $table->date('record_date');
                $table->timestamps();

                $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
                $table->foreign('production_cycle_id')->references('id')->on('budidaya_production_cycles')->onDelete('cascade');
            });
        }

        // 6. Harvests (Panen)
        if (!Schema::hasTable('budidaya_harvests')) {
            Schema::create('budidaya_harvests', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('tenant_id');
                $table->uuid('production_cycle_id');
                $table->decimal('total_weight_kg', 10, 2);
                $table->integer('total_quantity');
                $table->decimal('average_weight', 10, 2)->nullable(); // Calculated
                $table->date('harvest_date');
                $table->decimal('selling_price_per_kg', 15, 2);
                $table->timestamps();

                $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
                $table->foreign('production_cycle_id')->references('id')->on('budidaya_production_cycles')->onDelete('cascade');
            });
        }

        // 7. Sales (Penjualan Panen)
        if (!Schema::hasTable('budidaya_sales')) {
            Schema::create('budidaya_sales', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('tenant_id');
                $table->uuid('harvest_id');
                $table->string('buyer_name')->nullable();
                $table->decimal('total_amount', 15, 2);
                $table->enum('payment_status', ['pending', 'paid', 'failed'])->default('pending');
                $table->date('payment_date')->nullable();
                $table->timestamps();

                $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
                $table->foreign('harvest_id')->references('id')->on('budidaya_harvests')->onDelete('cascade');
            });
        }

        // 8. Budidaya Expenses (Biaya Operasional Lainnya)
        if (!Schema::hasTable('budidaya_expenses')) {
            Schema::create('budidaya_expenses', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('tenant_id');
                $table->uuid('production_cycle_id');
                $table->string('category'); // e.g., 'utilities', 'labor', 'equipment'
                $table->decimal('amount', 15, 2);
                $table->date('expense_date');
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
                $table->foreign('production_cycle_id')->references('id')->on('budidaya_production_cycles')->onDelete('cascade');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('budidaya_expenses');
        Schema::dropIfExists('budidaya_sales');
        Schema::dropIfExists('budidaya_harvests');
        Schema::dropIfExists('budidaya_mortality_logs');
        Schema::dropIfExists('budidaya_health_logs');
        Schema::dropIfExists('budidaya_feed_logs');
        Schema::dropIfExists('budidaya_stock_entries');
        Schema::dropIfExists('budidaya_production_cycles');
    }
};
