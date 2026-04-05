<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Retail\Controllers\CategoryController;
use App\Modules\Retail\Controllers\ProductController;
use App\Modules\Retail\Controllers\StockMovementController;
use App\Modules\Retail\Controllers\SaleController;
use App\Modules\Retail\Controllers\StaffController;

Route::middleware(['api', 'auth:sanctum', 'tenant', 'module_guard:Retail'])->group(function () {
    // Categories
    Route::prefix('retail/categories')->group(function () {
        Route::get('/', [CategoryController::class, 'index']);
        Route::get('/{id}', [CategoryController::class, 'show']);
        Route::post('/', [CategoryController::class, 'store']);
        Route::put('/{id}', [CategoryController::class, 'update']);
        Route::delete('/{id}', [CategoryController::class, 'destroy']);
    });

    // Staff Management
    Route::prefix('retail/staff')->group(function () {
        Route::get('/', [StaffController::class, 'index']);
        Route::post('/', [StaffController::class, 'store']);
        Route::put('/{id}', [StaffController::class, 'update']);
        Route::delete('/{id}', [StaffController::class, 'destroy']);
    });

    // Products
    Route::prefix('retail/products')->group(function () {
        Route::get('/low-stock', [ProductController::class, 'getLowStock']); // Specific route first
        Route::get('/', [ProductController::class, 'index']);
        Route::get('/{id}', [ProductController::class, 'show']);
        Route::post('/', [ProductController::class, 'store']);
        Route::put('/{id}', [ProductController::class, 'update']);
        Route::delete('/{id}', [ProductController::class, 'destroy']);
    });

    // Product Discounts
    Route::prefix('retail/product-discounts')->group(function () {
        Route::get('/', [\App\Modules\Retail\Controllers\ProductDiscountController::class, 'index']);
        Route::post('/', [\App\Modules\Retail\Controllers\ProductDiscountController::class, 'store']);
        Route::put('/{id}', [\App\Modules\Retail\Controllers\ProductDiscountController::class, 'update']);
        Route::delete('/{id}', [\App\Modules\Retail\Controllers\ProductDiscountController::class, 'destroy']);
    });

    // Stock Movements & Adjustments
    Route::prefix('retail/inventory')->group(function () {
        Route::get('/stock-adjustments', [\App\Modules\Retail\Controllers\StockAdjustmentController::class, 'index']);
        Route::post('/stock-adjustments', [\App\Modules\Retail\Controllers\StockAdjustmentController::class, 'store']);
    });

    Route::prefix('retail/stock-movements')->group(function () {
        Route::get('/', [StockMovementController::class, 'index']);
        Route::post('/', [StockMovementController::class, 'store']);
    });

    // Sales
    Route::prefix('retail/sales')->group(function () {
        Route::get('/recent', [SaleController::class, 'recent']);
        Route::get('/', [SaleController::class, 'index']);
        Route::post('/', [SaleController::class, 'store']);
        Route::post('/{id}/payment', [SaleController::class, 'recordPayment']);
        Route::post('/returns', [\App\Modules\Retail\Controllers\SaleReturnController::class, 'store']);
    });

    // Purchases
    Route::prefix('retail/purchases')->group(function () {
        Route::get('/', [\App\Modules\Retail\Controllers\PurchaseController::class, 'index']);
        Route::get('/create-context', [\App\Modules\Retail\Controllers\PurchaseController::class, 'createContext']);
        Route::get('/{id}', [\App\Modules\Retail\Controllers\PurchaseController::class, 'show']);
        Route::post('/', [\App\Modules\Retail\Controllers\PurchaseController::class, 'store']);
        Route::post('/{id}/receive', [\App\Modules\Retail\Controllers\PurchaseController::class, 'receive']);
        Route::post('/{id}/payment', [\App\Modules\Retail\Controllers\PurchaseController::class, 'recordPayment']);
    });

    // Activities
    Route::get('retail/activities', [\App\Modules\Retail\Controllers\ActivityController::class, 'index']);

    // Customers
    Route::prefix('retail/customers')->group(function () {
        Route::get('/', [\App\Modules\Retail\Controllers\CustomerController::class, 'index']);
        Route::get('/{id}', [\App\Modules\Retail\Controllers\CustomerController::class, 'show']);
        Route::post('/', [\App\Modules\Retail\Controllers\CustomerController::class, 'store']);
        Route::put('/{id}', [\App\Modules\Retail\Controllers\CustomerController::class, 'update']);
        Route::delete('/{id}', [\App\Modules\Retail\Controllers\CustomerController::class, 'destroy']);
    });

    // Suppliers
    Route::prefix('retail/suppliers')->group(function () {
        Route::get('/', [\App\Modules\Retail\Controllers\SupplierController::class, 'index']);
        Route::get('/{id}', [\App\Modules\Retail\Controllers\SupplierController::class, 'show']);
        Route::post('/', [\App\Modules\Retail\Controllers\SupplierController::class, 'store']);
        Route::put('/{id}', [\App\Modules\Retail\Controllers\SupplierController::class, 'update']);
        Route::delete('/{id}', [\App\Modules\Retail\Controllers\SupplierController::class, 'destroy']);
    });

    // Reports & Analytics
    Route::prefix('retail/reports')->group(function () {
        Route::get('/summary', [\App\Modules\Retail\Controllers\ReportController::class, 'getSummary']);
        Route::get('/sales-chart', [\App\Modules\Retail\Controllers\ReportController::class, 'getSalesChart']);
        Route::get('/top-products', [\App\Modules\Retail\Controllers\ReportController::class, 'getTopProducts']);
        Route::get('/category-distribution', [\App\Modules\Retail\Controllers\ReportController::class, 'getCategoryDistribution']);
        Route::get('/dashboard', [\App\Modules\Retail\Controllers\ReportController::class, 'getDashboard']);
        Route::get('/profit-loss', [\App\Modules\Retail\Controllers\ReportController::class, 'getProfitLoss']);
        Route::get('/cash-flow', [\App\Modules\Retail\Controllers\ReportController::class, 'getCashFlow']);
        Route::get('/stocks', [\App\Modules\Retail\Controllers\ReportController::class, 'getStocks']);
        Route::get('/sales', [\App\Modules\Retail\Controllers\ReportController::class, 'getSales']);
        Route::get('/export/sales', [\App\Modules\Retail\Controllers\ReportController::class, 'exportSales']);
        Route::get('/export/profit-loss', [\App\Modules\Retail\Controllers\ReportController::class, 'exportProfitLoss']);
        Route::get('/payables-receivables', [\App\Modules\Retail\Controllers\ReportController::class, 'getPayablesReceivables']);
        Route::get('/receivables-transactions', [\App\Modules\Retail\Controllers\ReportController::class, 'getReceivablesTransactions']);
        Route::get('/payables-transactions', [\App\Modules\Retail\Controllers\ReportController::class, 'getPayablesTransactions']);
        Route::get('/recent-payments', [\App\Modules\Retail\Controllers\ReportController::class, 'getRecentPayments']);
        Route::get('/notifications', [\App\Modules\Retail\Controllers\ReportController::class, 'getNotifications']);
    });

    // Expenses
    Route::prefix('retail/expenses')->group(function () {
        Route::get('/', [\App\Modules\Retail\Controllers\ExpenseController::class, 'index']);
        Route::post('/', [\App\Modules\Retail\Controllers\ExpenseController::class, 'store']);
        Route::delete('/{id}', [\App\Modules\Retail\Controllers\ExpenseController::class, 'destroy']);
    });
});
