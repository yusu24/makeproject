<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Admin\Controllers\DashboardController;
use App\Modules\Admin\Controllers\TenantController;
use App\Modules\Admin\Controllers\PlanController;
use App\Modules\Admin\Controllers\ActivityLogController;

Route::middleware(['auth:sanctum'])->group(function () {
    // Dashboard Analytics
    Route::get('/dashboard', [DashboardController::class, 'index']);

    // Tenant Management
    Route::get('/tenants', [TenantController::class, 'index']);
    Route::get('/tenants/{id}', [TenantController::class, 'show']);
    Route::patch('/tenants/{id}/status', [TenantController::class, 'updateStatus']);
    Route::post('/tenants/{id}/reset-password', [TenantController::class, 'resetPassword']);
    Route::delete('/tenants/{id}', [TenantController::class, 'destroy']);

    // Subscription Plans
    Route::get('/plans', [PlanController::class, 'index']);
    Route::post('/plans', [PlanController::class, 'store']);
    Route::put('/plans/{id}', [PlanController::class, 'update']);
    Route::delete('/plans/{id}', [PlanController::class, 'destroy']);

    // Activity Logs
    Route::get('/activity-logs', [ActivityLogController::class, 'index']);
});
