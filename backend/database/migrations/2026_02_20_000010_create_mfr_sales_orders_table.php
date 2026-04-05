<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('mfr_sales_orders', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->index();
            $table->string('so_number')->unique();
            $table->string('customer_name');
            $table->string('customer_phone')->nullable();
            $table->enum('status', ['draft', 'confirmed', 'shipped', 'done', 'canceled'])->default('draft');
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->decimal('total_hpp', 15, 2)->default(0);
            $table->date('order_date')->nullable();
            $table->date('delivery_date')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mfr_sales_orders');
    }
};
