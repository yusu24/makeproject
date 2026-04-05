<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Budidaya\Controllers\BudidayaTypeController;
use App\Modules\Budidaya\Controllers\BudidayaLocationController;
use App\Modules\Budidaya\Controllers\BudidayaProductController;
use App\Modules\Budidaya\Controllers\BudidayaSupplierController;
use App\Modules\Budidaya\Controllers\BudidayaCycleController;
use App\Modules\Budidaya\Controllers\BudidayaMonitoringController;
use App\Modules\Budidaya\Controllers\BudidayaHarvestController;
use App\Modules\Budidaya\Controllers\BudidayaCostController;
use App\Modules\Budidaya\Controllers\BudidayaWaterQualityController;
use App\Modules\Budidaya\Controllers\BudidayaStaffController;

Route::middleware(['api', 'auth:sanctum', 'tenant', 'module_guard:Budidaya'])->group(function () {
    // Staff Management
    Route::prefix('budidaya/staff')->group(function () {
        Route::get('/', [BudidayaStaffController::class, 'index']);
        Route::post('/', [BudidayaStaffController::class, 'store']);
        Route::put('/{id}', [BudidayaStaffController::class, 'update']);
        Route::delete('/{id}', [BudidayaStaffController::class, 'destroy']);
    });

    // Types
    Route::prefix('budidaya/types')->group(function () {
        Route::get('/', [BudidayaTypeController::class, 'index']);
        Route::get('/{id}', [BudidayaTypeController::class, 'show']);
        Route::post('/', [BudidayaTypeController::class, 'store']);
        Route::put('/{id}', [BudidayaTypeController::class, 'update']);
        Route::delete('/{id}', [BudidayaTypeController::class, 'destroy']);
    });

    // Locations
    Route::prefix('budidaya/locations')->group(function () {
        Route::get('/', [BudidayaLocationController::class, 'index']);
        Route::post('/', [BudidayaLocationController::class, 'store']);
        Route::put('/{id}', [BudidayaLocationController::class, 'update']);
        Route::delete('/{id}', [BudidayaLocationController::class, 'destroy']);
    });

    // Products
    Route::prefix('budidaya/products')->group(function () {
        Route::get('/', [BudidayaProductController::class, 'index']);
        Route::post('/', [BudidayaProductController::class, 'store']);
        Route::put('/{id}', [BudidayaProductController::class, 'update']);
        Route::delete('/{id}', [BudidayaProductController::class, 'destroy']);
    });

    // Suppliers
    Route::prefix('budidaya/suppliers')->group(function () {
        Route::get('/', [BudidayaSupplierController::class, 'index']);
        Route::post('/', [BudidayaSupplierController::class, 'store']);
        Route::put('/{id}', [BudidayaSupplierController::class, 'update']);
        Route::delete('/{id}', [BudidayaSupplierController::class, 'destroy']);
    });

    // Cycles
    Route::prefix('budidaya/cycles')->group(function () {
        Route::get('/', [BudidayaCycleController::class, 'index']);
        Route::get('/{id}', [BudidayaCycleController::class, 'show']);
        Route::post('/', [BudidayaCycleController::class, 'store']);
        Route::put('/{id}', [BudidayaCycleController::class, 'update']);
        Route::delete('/{id}', [BudidayaCycleController::class, 'destroy']);
    });

    // Monitorings
    Route::prefix('budidaya/monitorings')->group(function () {
        Route::get('/', [BudidayaMonitoringController::class, 'index']);
        Route::post('/', [BudidayaMonitoringController::class, 'store']);
        Route::delete('/{id}', [BudidayaMonitoringController::class, 'destroy']);
    });

    // Harvests
    Route::prefix('budidaya/harvests')->group(function () {
        Route::get('/', [BudidayaHarvestController::class, 'index']);
        Route::post('/', [BudidayaHarvestController::class, 'store']);
        Route::delete('/{id}', [BudidayaHarvestController::class, 'destroy']);
    });

    // Costs
    Route::prefix('budidaya/costs')->group(function () {
        Route::get('/', [BudidayaCostController::class, 'index']);
        Route::post('/', [BudidayaCostController::class, 'store']);
        Route::delete('/{id}', [BudidayaCostController::class, 'destroy']);
    });

    // Water Qualities
    Route::prefix('budidaya/water-qualities')->group(function () {
        Route::get('/', [BudidayaWaterQualityController::class, 'index']);
        Route::post('/', [BudidayaWaterQualityController::class, 'store']);
        Route::delete('/{id}', [BudidayaWaterQualityController::class, 'destroy']);
    });
});
