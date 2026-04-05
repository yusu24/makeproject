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
        Schema::table('retail_purchases', function (Blueprint $table) {
            $table->decimal('amount_paid', 15, 2)->default(0)->after('total');
            $table->string('payment_method')->nullable()->after('amount_paid');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('retail_purchases', function (Blueprint $table) {
            //
        });
    }
};
