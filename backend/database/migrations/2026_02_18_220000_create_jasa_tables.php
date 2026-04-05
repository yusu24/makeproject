<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Service Categories
        Schema::create('jasa_service_categories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('name');
            $table->string('slug')->nullable();
            $table->text('description')->nullable();
            $table->string('color', 20)->default('#6366f1');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['tenant_id', 'is_active']);
        });

        // Services (Layanan)
        Schema::create('jasa_services', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('category_id')->nullable();
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('price', 15, 2)->default(0);
            $table->integer('duration_minutes')->default(60)->comment('Estimated duration in minutes');
            $table->string('unit', 50)->default('pekerjaan')->comment('e.g. pekerjaan, jam, unit');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['tenant_id', 'is_active']);
            $table->foreign('category_id')->references('id')->on('jasa_service_categories')->nullOnDelete();
        });

        // Customers
        Schema::create('jasa_customers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('name');
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->text('notes')->nullable();
            $table->integer('total_transactions')->default(0);
            $table->decimal('total_spent', 15, 2)->default(0);
            $table->timestamp('last_transaction_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['tenant_id']);
        });

        // Employees (Pegawai)
        Schema::create('jasa_employees', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('user_id')->nullable()->comment('Link to tenant_users if applicable');
            $table->string('name');
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('role', 50)->default('staff')->comment('staff, manager, technician');
            $table->decimal('commission_percent', 5, 2)->default(0)->comment('Commission percentage per transaction');
            $table->decimal('base_salary', 15, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['tenant_id', 'is_active']);
        });

        // Bookings
        Schema::create('jasa_bookings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('customer_id');
            $table->uuid('employee_id')->nullable();
            $table->string('booking_number', 50)->unique();
            $table->dateTime('scheduled_at');
            $table->integer('duration_minutes')->default(60);
            $table->string('status', 30)->default('pending')
                ->comment('pending, confirmed, on_process, completed, canceled');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['tenant_id', 'status']);
            $table->index(['tenant_id', 'scheduled_at']);
            $table->foreign('customer_id')->references('id')->on('jasa_customers');
            $table->foreign('employee_id')->references('id')->on('jasa_employees')->nullOnDelete();
        });

        // Booking Items (services in a booking)
        Schema::create('jasa_booking_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('booking_id');
            $table->uuid('service_id');
            $table->string('service_name');
            $table->decimal('price', 15, 2);
            $table->integer('quantity')->default(1);
            $table->decimal('subtotal', 15, 2);
            $table->timestamps();
            $table->foreign('booking_id')->references('id')->on('jasa_bookings')->cascadeOnDelete();
            $table->foreign('service_id')->references('id')->on('jasa_services');
        });

        // Transactions / Invoices
        Schema::create('jasa_transactions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('booking_id')->nullable();
            $table->uuid('customer_id');
            $table->string('invoice_number', 50)->unique();
            $table->date('transaction_date');
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->decimal('paid_amount', 15, 2)->default(0);
            $table->string('payment_method', 50)->nullable()->comment('cash, transfer, qris, credit');
            $table->string('payment_status', 30)->default('unpaid')->comment('unpaid, partial, paid');
            $table->string('status', 30)->default('draft')->comment('draft, confirmed, completed, canceled');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['tenant_id', 'payment_status']);
            $table->index(['tenant_id', 'transaction_date']);
            $table->foreign('customer_id')->references('id')->on('jasa_customers');
            $table->foreign('booking_id')->references('id')->on('jasa_bookings')->nullOnDelete();
        });

        // Transaction Items
        Schema::create('jasa_transaction_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('transaction_id');
            $table->uuid('service_id')->nullable();
            $table->string('description');
            $table->decimal('price', 15, 2);
            $table->integer('quantity')->default(1);
            $table->decimal('discount', 15, 2)->default(0);
            $table->decimal('subtotal', 15, 2);
            $table->timestamps();
            $table->foreign('transaction_id')->references('id')->on('jasa_transactions')->cascadeOnDelete();
            $table->foreign('service_id')->references('id')->on('jasa_services')->nullOnDelete();
        });

        // Work Orders (Job Tracking)
        Schema::create('jasa_work_orders', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('transaction_id')->nullable();
            $table->uuid('customer_id');
            $table->uuid('employee_id')->nullable();
            $table->string('wo_number', 50)->unique();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('status', 30)->default('pending')
                ->comment('pending, in_progress, waiting_parts, completed, canceled');
            $table->integer('progress_percent')->default(0);
            $table->dateTime('estimated_completion')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->text('technician_notes')->nullable();
            $table->json('photos')->nullable()->comment('Array of photo URLs');
            $table->timestamps();
            $table->softDeletes();
            $table->index(['tenant_id', 'status']);
            $table->foreign('customer_id')->references('id')->on('jasa_customers');
            $table->foreign('employee_id')->references('id')->on('jasa_employees')->nullOnDelete();
            $table->foreign('transaction_id')->references('id')->on('jasa_transactions')->nullOnDelete();
        });

        // Expenses (Pengeluaran)
        Schema::create('jasa_expenses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('category', 100)->comment('operasional, gaji, alat, lainnya');
            $table->string('description');
            $table->decimal('amount', 15, 2);
            $table->date('expense_date');
            $table->string('payment_method', 50)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['tenant_id', 'expense_date']);
        });

        // Commissions
        Schema::create('jasa_commissions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('employee_id');
            $table->uuid('transaction_id');
            $table->decimal('transaction_amount', 15, 2);
            $table->decimal('commission_percent', 5, 2);
            $table->decimal('commission_amount', 15, 2);
            $table->string('status', 30)->default('pending')->comment('pending, paid');
            $table->date('period_month')->comment('First day of the month for grouping');
            $table->timestamps();
            $table->index(['tenant_id', 'employee_id', 'period_month']);
            $table->foreign('employee_id')->references('id')->on('jasa_employees');
            $table->foreign('transaction_id')->references('id')->on('jasa_transactions');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jasa_commissions');
        Schema::dropIfExists('jasa_expenses');
        Schema::dropIfExists('jasa_work_orders');
        Schema::dropIfExists('jasa_transaction_items');
        Schema::dropIfExists('jasa_transactions');
        Schema::dropIfExists('jasa_booking_items');
        Schema::dropIfExists('jasa_bookings');
        Schema::dropIfExists('jasa_employees');
        Schema::dropIfExists('jasa_customers');
        Schema::dropIfExists('jasa_services');
        Schema::dropIfExists('jasa_service_categories');
    }
};
