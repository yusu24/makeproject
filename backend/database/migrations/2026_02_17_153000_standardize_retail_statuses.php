<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Update retail_sales status
        DB::table('retail_sales')->where('status', 'pending')->update(['status' => 'PENDING']);
        DB::table('retail_sales')->where('status', 'completed')->update(['status' => 'COMPLETED']);
        DB::table('retail_sales')->where('status', 'cancelled')->update(['status' => 'CANCELLED']);
        DB::table('retail_sales')->where('status', 'returned')->update(['status' => 'RETURNED']);
        DB::table('retail_sales')->where('status', 'partially returned')->update(['status' => 'PARTIAL_RETURN']);

        // Update retail_purchases status
        DB::table('retail_purchases')->where('status', 'pending')->update(['status' => 'PENDING']);
        DB::table('retail_purchases')->where('status', 'completed')->update(['status' => 'COMPLETED']);
        DB::table('retail_purchases')->where('status', 'cancelled')->update(['status' => 'CANCELLED']);

        // Update retail_products status
        DB::table('retail_products')->where('status', 'Active')->update(['status' => 'ACTIVE']);
        DB::table('retail_products')->where('status', 'Inactive')->update(['status' => 'INACTIVE']);
        DB::table('retail_products')->where('status', 'Draft')->update(['status' => 'DRAFT']);
        DB::table('retail_products')->where('status', 'Archived')->update(['status' => 'ARCHIVED']);
    }

    public function down(): void
    {
        // Revert retail_sales status
        DB::table('retail_sales')->where('status', 'PENDING')->update(['status' => 'pending']);
        DB::table('retail_sales')->where('status', 'COMPLETED')->update(['status' => 'completed']);
        DB::table('retail_sales')->where('status', 'CANCELLED')->update(['status' => 'cancelled']);
        DB::table('retail_sales')->where('status', 'RETURNED')->update(['status' => 'returned']);
        DB::table('retail_sales')->where('status', 'PARTIAL_RETURN')->update(['status' => 'partially returned']);

        // Revert retail_purchases status
        DB::table('retail_purchases')->where('status', 'PENDING')->update(['status' => 'pending']);
        DB::table('retail_purchases')->where('status', 'COMPLETED')->update(['status' => 'completed']);
        DB::table('retail_purchases')->where('status', 'CANCELLED')->update(['status' => 'cancelled']);

        // Revert retail_products status
        DB::table('retail_products')->where('status', 'ACTIVE')->update(['status' => 'Active']);
        DB::table('retail_products')->where('status', 'INACTIVE')->update(['status' => 'Inactive']);
        DB::table('retail_products')->where('status', 'DRAFT')->update(['status' => 'Draft']);
        DB::table('retail_products')->where('status', 'ARCHIVED')->update(['status' => 'Archived']);
    }
};
