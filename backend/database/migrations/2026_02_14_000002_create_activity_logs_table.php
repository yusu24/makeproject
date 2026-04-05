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
        Schema::create('activity_logs', function (Blueprint $col) {
            $col->engine = 'InnoDB';
            $col->collation = 'utf8mb4_unicode_ci';
            $col->id();
            $col->foreignUuid('tenant_id')->nullable()->constrained('tenants')->onDelete('cascade');
            $col->foreignUuid('user_id')->nullable()->constrained('users')->onDelete('cascade');
            $col->string('action');
            $col->text('description')->nullable();
            $col->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
