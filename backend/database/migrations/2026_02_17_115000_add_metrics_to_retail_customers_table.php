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
        Schema::table('retail_customers', function (Blueprint $table) {
            $table->decimal('total_spent', 15, 2)->default(0)->after('address');
            $table->integer('points')->default(0)->after('total_spent');
            $table->integer('visits')->default(0)->after('points');
            $table->timestamp('last_visit')->nullable()->after('visits');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('retail_customers', function (Blueprint $table) {
            $table->dropColumn(['total_spent', 'points', 'visits', 'last_visit']);
        });
    }
};
