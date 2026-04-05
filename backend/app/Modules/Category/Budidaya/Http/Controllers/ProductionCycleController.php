<?php

namespace App\Modules\Category\Budidaya\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Category\Budidaya\Models\ProductionCycle;
use App\Modules\Category\Budidaya\Services\BudidayaService;
use Illuminate\Http\Request;

class ProductionCycleController extends Controller
{
    protected $service;

    public function __construct(BudidayaService $service)
    {
        $this->service = $service;
    }

    public function index(Request $request)
    {
        $query = ProductionCycle::query();

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        return response()->json($query->orderBy('created_at', 'desc')->get());
    }

    public function show($id)
    {
        $cycle = ProductionCycle::with(['stockEntries', 'feedLogs', 'healthLogs', 'mortalityLogs', 'harvests', 'expenses'])
            ->findOrFail($id);
            
        return response()->json($cycle);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string',
            'type' => 'required|in:fish,chicken',
            'start_date' => 'required|date',
            'total_initial_stock' => 'required|integer|min:1',
            // Stock Entry details
            'stock_price' => 'required|numeric|min:0',
            'stock_supplier' => 'nullable|string',
        ]);

        $cycleData = $request->only(['name', 'type', 'start_date', 'total_initial_stock']);
        $cycleData['tenant_id'] = app(\App\Core\Services\TenantService::class)->getTenantId();

        $stockData = [
            'quantity' => $validated['total_initial_stock'],
            'purchase_price' => $validated['stock_price'],
            'purchase_date' => $validated['start_date'],
            'supplier' => $validated['stock_supplier'] ?? null,
        ];

        $cycle = $this->service->createCycle($cycleData, $stockData);

        return response()->json($cycle, 201);
    }

    public function close(Request $request, $id)
    {
        $cycle = ProductionCycle::findOrFail($id);
        $this->service->closeCycle($cycle);
        
        return response()->json(['message' => 'Cycle closed successfully', 'cycle' => $cycle]);
    }
}
