<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Jasa\Controllers\JasaDashboardController;
use App\Modules\Jasa\Controllers\JasaMasterDataController;
use App\Modules\Jasa\Controllers\JasaCustomerController;
use App\Modules\Jasa\Controllers\JasaEmployeeController;
use App\Modules\Jasa\Controllers\JasaBookingController;
use App\Modules\Jasa\Controllers\JasaTransactionController;
use App\Modules\Jasa\Controllers\JasaWorkOrderController;
use App\Modules\Jasa\Controllers\JasaExpenseController;
use App\Modules\Jasa\Controllers\JasaCommissionController;

Route::middleware(['api', 'auth:sanctum', 'tenant', 'module_guard:jasa'])->group(function () {

    // Dashboard
    Route::get('jasa/dashboard', [JasaDashboardController::class, 'index']);

    // Master Data – Service Categories
    Route::prefix('jasa/categories')->group(function () {
        Route::get('/', [JasaMasterDataController::class, 'indexCategories']);
        Route::post('/', [JasaMasterDataController::class, 'storeCategory']);
        Route::put('/{id}', [JasaMasterDataController::class, 'updateCategory']);
        Route::delete('/{id}', [JasaMasterDataController::class, 'destroyCategory']);
    });

    // Master Data – Services (Layanan)
    Route::prefix('jasa/services')->group(function () {
        Route::get('/', [JasaMasterDataController::class, 'indexServices']);
        Route::post('/', [JasaMasterDataController::class, 'storeService']);
        Route::put('/{id}', [JasaMasterDataController::class, 'updateService']);
        Route::delete('/{id}', [JasaMasterDataController::class, 'destroyService']);
    });

    // Customers
    Route::prefix('jasa/customers')->group(function () {
        Route::get('/', [JasaCustomerController::class, 'index']);
        Route::post('/', [JasaCustomerController::class, 'store']);
        Route::put('/{id}', [JasaCustomerController::class, 'update']);
        Route::delete('/{id}', [JasaCustomerController::class, 'destroy']);
    });

    // Employees
    Route::prefix('jasa/employees')->group(function () {
        Route::get('/', [JasaEmployeeController::class, 'index']);
        Route::post('/', [JasaEmployeeController::class, 'store']);
        Route::put('/{id}', [JasaEmployeeController::class, 'update']);
        Route::delete('/{id}', [JasaEmployeeController::class, 'destroy']);
    });

    // Bookings
    Route::prefix('jasa/bookings')->group(function () {
        Route::get('/', [JasaBookingController::class, 'index']);
        Route::get('/today', [JasaBookingController::class, 'today']);
        Route::post('/', [JasaBookingController::class, 'store']);
        Route::put('/{id}', [JasaBookingController::class, 'update']);
        Route::delete('/{id}', [JasaBookingController::class, 'destroy']);
    });

    // Transactions
    Route::prefix('jasa/transactions')->group(function () {
        Route::get('/', [JasaTransactionController::class, 'index']);
        Route::post('/', [JasaTransactionController::class, 'store']);
        Route::patch('/{id}/payment', [JasaTransactionController::class, 'updatePayment']);
        Route::delete('/{id}', [JasaTransactionController::class, 'destroy']);
        Route::get('/report/financial', [JasaTransactionController::class, 'financialReport'])->middleware('role:owner|manager');
    });

    // Work Orders
    Route::prefix('jasa/work-orders')->group(function () {
        Route::get('/', [JasaWorkOrderController::class, 'index']);
        Route::post('/', [JasaWorkOrderController::class, 'store']);
        Route::put('/{id}', [JasaWorkOrderController::class, 'update']);
        Route::delete('/{id}', [JasaWorkOrderController::class, 'destroy']);
    });

    // Expenses
    Route::prefix('jasa/expenses')->middleware('role:owner|manager')->group(function () {
        Route::get('/', [JasaExpenseController::class, 'index']);
        Route::post('/', [JasaExpenseController::class, 'store']);
        Route::put('/{id}', [JasaExpenseController::class, 'update']);
        Route::delete('/{id}', [JasaExpenseController::class, 'destroy']);
    });

    // Commissions
    Route::get('jasa/commissions', [JasaCommissionController::class, 'index'])->middleware('role:owner|manager');
});
