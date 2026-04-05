<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Category\Budidaya\Http\Controllers\ProductionCycleController;
use App\Modules\Category\Budidaya\Http\Controllers\LogController;
use App\Modules\Category\Budidaya\Http\Controllers\HarvestController;
use App\Modules\Category\Budidaya\Http\Controllers\FinanceController;

Route::middleware('auth:sanctum')->group(function () {
    
    // Production Cycles
    Route::get('/cycles', [ProductionCycleController::class, 'index']);
    Route::post('/cycles', [ProductionCycleController::class, 'store']);
    Route::get('/cycles/{id}', [ProductionCycleController::class, 'show']);
    Route::post('/cycles/{id}/close', [ProductionCycleController::class, 'close']);

    // Logs
    Route::post('/cycles/{id}/feed', [LogController::class, 'storeFeed']);
    Route::post('/cycles/{id}/health', [LogController::class, 'storeHealth']);
    Route::post('/cycles/{id}/mortality', [LogController::class, 'storeMortality']);
    Route::post('/cycles/{id}/expenses', [LogController::class, 'storeExpense']);

    // Harvest & Sales
    Route::post('/cycles/{id}/harvest', [HarvestController::class, 'store']);
    Route::get('/cycles/{id}/harvests', [HarvestController::class, 'index']); // Need to implement index in controller if needed, currently show covers it via relationships

    // Finance
    Route::get('/cycles/{id}/finance', [FinanceController::class, 'summary']);

});
