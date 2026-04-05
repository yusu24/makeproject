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
        Schema::dropIfExists('budidaya_expenses');
        Schema::dropIfExists('budidaya_sales');
        Schema::dropIfExists('budidaya_harvests');
        Schema::dropIfExists('budidaya_mortality_logs');
        Schema::dropIfExists('budidaya_health_logs');
        Schema::dropIfExists('budidaya_feed_logs');
        Schema::dropIfExists('budidaya_stock_entries');
        Schema::dropIfExists('budidaya_production_cycles');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No reverse needed as we are replacing these tables with new ones
    }
};
