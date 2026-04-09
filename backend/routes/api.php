<?php

use App\Http\Controllers\AuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', [AuthController::class, 'user']);
    Route::put('/user/profile', [AuthController::class, 'updateProfile']);
    Route::put('/user/password', [AuthController::class, 'updatePassword']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Route to check tenant access (protected by tenant middleware)
    Route::middleware('tenant')->group(function () {
        Route::get('/tenant/check', function (Request $request) {
            return response()->json([
                'message' => 'Tenant access granted',
                'tenant' => app(\App\Core\Services\TenantService::class)->getTenant(),
            ]);
        });
    });
});

// Super Admin Routes
Route::middleware(['auth:sanctum', \App\Http\Middleware\AdminMiddleware::class])->prefix('admin')->group(function () {
    Route::get('/stats', [\App\Http\Controllers\Admin\Api\AdminDashboardController::class, 'stats']);
    Route::get('/tenants', [\App\Http\Controllers\Admin\Api\TenantController::class, 'index']);
    Route::apiResource('/tenants', \App\Http\Controllers\Admin\Api\TenantController::class)->except(['index']);
    Route::apiResource('/saas-admins', \App\Http\Controllers\Admin\Api\SaasAdminController::class);
    Route::apiResource('/subscription-plans', \App\Http\Controllers\Admin\Api\SubscriptionPlanController::class);
});

// Modular routes are automatically loaded by ModuleServiceProvider or their own ServiceProviders

