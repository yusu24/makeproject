<?php

namespace App\Modules\Category\Budidaya\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Category\Budidaya\Models\ProductionCycle;
use App\Modules\Category\Budidaya\Services\BudidayaService;
use Illuminate\Http\Request;

class LogController extends Controller
{
    protected $service;

    public function __construct(BudidayaService $service)
    {
        $this->service = $service;
    }

    public function storeFeed(Request $request, $cycleId)
    {
        $cycle = ProductionCycle::findOrFail($cycleId);
        
        $validated = $request->validate([
            'feed_name' => 'required|string',
            'quantity_kg' => 'required|numeric|min:0',
            'cost' => 'required|numeric|min:0',
            'feed_date' => 'required|date',
        ]);

        $log = $this->service->addFeedLog($cycle, $validated);

        return response()->json($log, 201);
    }

    public function storeHealth(Request $request, $cycleId)
    {
        $cycle = ProductionCycle::findOrFail($cycleId);

        $validated = $request->validate([
            'treatment_name' => 'required|string',
            'cost' => 'required|numeric|min:0',
            'treatment_date' => 'required|date',
            'notes' => 'nullable|string',
        ]);

        $log = $this->service->addHealthLog($cycle, $validated);

        return response()->json($log, 201);
    }

    public function storeMortality(Request $request, $cycleId)
    {
        $cycle = ProductionCycle::findOrFail($cycleId);

        $validated = $request->validate([
            'quantity' => 'required|integer|min:1',
            'reason' => 'nullable|string',
            'record_date' => 'required|date',
        ]);

        $log = $this->service->addMortalityLog($cycle, $validated);

        return response()->json($log, 201);
    }

    public function storeExpense(Request $request, $cycleId)
    {
        $cycle = ProductionCycle::findOrFail($cycleId);

        $validated = $request->validate([
            'category' => 'required|string',
            'amount' => 'required|numeric|min:0',
            'expense_date' => 'required|date',
            'notes' => 'nullable|string',
        ]);

        $log = $this->service->addExpense($cycle, $validated);

        return response()->json($log, 201);
    }
}
