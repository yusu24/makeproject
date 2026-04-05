<?php

namespace App\Modules\Category\Budidaya\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Category\Budidaya\Models\ProductionCycle;
use App\Modules\Category\Budidaya\Services\BudidayaFinanceService;
use Illuminate\Http\Request;

class FinanceController extends Controller
{
    protected $financeService;

    public function __construct(BudidayaFinanceService $financeService)
    {
        $this->financeService = $financeService;
    }

    public function summary($cycleId)
    {
        $cycle = ProductionCycle::with([
            'stockEntries', 
            'feedLogs', 
            'healthLogs', 
            'mortalityLogs', 
            'expenses', 
            'harvests.sales' // Important for revenue calculation
        ])->findOrFail($cycleId);

        $summary = $this->financeService->getCycleFinancialSummary($cycle);

        return response()->json($summary);
    }
}
