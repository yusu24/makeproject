<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Manufaktur\Controllers\MfrDashboardController;
use App\Modules\Manufaktur\Controllers\MfrMasterDataController;
use App\Modules\Manufaktur\Controllers\MfrWorkOrderController;
use App\Modules\Manufaktur\Controllers\MfrPurchaseController;
use App\Modules\Manufaktur\Controllers\MfrSalesController;
use App\Modules\Manufaktur\Controllers\MfrInventoryController;
use App\Modules\Manufaktur\Controllers\MfrReportController;

Route::middleware(['api', 'auth:sanctum', 'tenant', 'module_guard:manufaktur'])->group(function () {

    // Dashboard
    Route::get('manufaktur/dashboard', [MfrDashboardController::class, 'index']);

    // Master Data – Suppliers
    Route::prefix('manufaktur/suppliers')->group(function () {
        Route::get('/', [MfrMasterDataController::class, 'indexSuppliers']);
        Route::post('/', [MfrMasterDataController::class, 'storeSupplier']);
        Route::put('/{id}', [MfrMasterDataController::class, 'updateSupplier']);
        Route::delete('/{id}', [MfrMasterDataController::class, 'destroySupplier']);
    });

    // Master Data – Raw Materials
    Route::prefix('manufaktur/raw-materials')->group(function () {
        Route::get('/', [MfrMasterDataController::class, 'indexRawMaterials']);
        Route::post('/', [MfrMasterDataController::class, 'storeRawMaterial']);
        Route::put('/{id}', [MfrMasterDataController::class, 'updateRawMaterial']);
        Route::delete('/{id}', [MfrMasterDataController::class, 'destroyRawMaterial']);
    });

    // Master Data – Finished Products
    Route::prefix('manufaktur/finished-products')->group(function () {
        Route::get('/', [MfrMasterDataController::class, 'indexFinishedProducts']);
        Route::post('/', [MfrMasterDataController::class, 'storeFinishedProduct']);
        Route::put('/{id}', [MfrMasterDataController::class, 'updateFinishedProduct']);
        Route::delete('/{id}', [MfrMasterDataController::class, 'destroyFinishedProduct']);
    });

    // Master Data – BOM
    Route::get('manufaktur/bom/{productId}', [MfrMasterDataController::class, 'showBom']);
    Route::post('manufaktur/bom/{productId}', [MfrMasterDataController::class, 'saveBom']);

    // Work Orders
    Route::prefix('manufaktur/work-orders')->group(function () {
        Route::get('/', [MfrWorkOrderController::class, 'index']);
        Route::post('/', [MfrWorkOrderController::class, 'store']);
        Route::put('/{id}', [MfrWorkOrderController::class, 'update']);
        Route::post('/{id}/process', [MfrWorkOrderController::class, 'process']);
        Route::post('/{id}/complete', [MfrWorkOrderController::class, 'complete']);
        Route::post('/{id}/cancel', [MfrWorkOrderController::class, 'cancel']);
        Route::delete('/{id}', [MfrWorkOrderController::class, 'destroy']);
    });

    // Purchase Orders
    Route::prefix('manufaktur/purchases')->group(function () {
        Route::get('/', [MfrPurchaseController::class, 'index']);
        Route::post('/', [MfrPurchaseController::class, 'store']);
        Route::put('/{id}', [MfrPurchaseController::class, 'update']);
        Route::post('/{id}/receive', [MfrPurchaseController::class, 'receive']);
        Route::delete('/{id}', [MfrPurchaseController::class, 'destroy']);
    });

    // Sales Orders
    Route::prefix('manufaktur/sales')->group(function () {
        Route::get('/', [MfrSalesController::class, 'index']);
        Route::post('/', [MfrSalesController::class, 'store']);
        Route::put('/{id}', [MfrSalesController::class, 'update']);
        Route::post('/{id}/ship', [MfrSalesController::class, 'ship']);
        Route::delete('/{id}', [MfrSalesController::class, 'destroy']);
    });

    // Inventory
    Route::prefix('manufaktur/inventory')->group(function () {
        Route::get('/raw-materials', [MfrInventoryController::class, 'rawMaterials']);
        Route::get('/finished-products', [MfrInventoryController::class, 'finishedProducts']);
        Route::get('/movements', [MfrInventoryController::class, 'movements']);
        Route::post('/adjust', [MfrInventoryController::class, 'adjust']);
    });

    // Reports
    Route::prefix('manufaktur/reports')->middleware('role:owner|manager')->group(function () {
        Route::get('/profit-loss', [MfrReportController::class, 'profitLoss']);
        Route::get('/hpp-per-product', [MfrReportController::class, 'hppPerProduct']);
        Route::get('/margin-analysis', [MfrReportController::class, 'marginAnalysis']);
        Route::get('/wo-variance', [MfrReportController::class, 'woVariance']);
    });
});
