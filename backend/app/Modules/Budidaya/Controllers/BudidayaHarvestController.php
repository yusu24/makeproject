<?php

namespace App\Modules\Budidaya\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Budidaya\Repositories\BudidayaHarvestRepository;
use App\Modules\Budidaya\Services\BudidayaService;
use Illuminate\Http\Request;

class BudidayaHarvestController extends Controller
{
    protected $harvestRepo;
    protected $budidayaService;

    public function __construct(BudidayaHarvestRepository $harvestRepo, BudidayaService $budidayaService)
    {
        $this->harvestRepo = $harvestRepo;
        $this->budidayaService = $budidayaService;
    }

    public function index(Request $request)
    {
        $cycleId = $request->query('cycle_id');
        if (!$cycleId) {
            return response()->json(['message' => 'cycle_id is required'], 400);
        }
        return response()->json(['data' => $this->harvestRepo->getByCycle($cycleId)]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'cycle_id' => 'required|exists:budidaya_cycles,id',
            'date' => 'required|date',
            'quantity' => 'required|integer|min:1',
            'weight' => 'required|numeric|min:0.01',
            'price_per_kg' => 'required|numeric|min:0',
            'total_revenue' => 'required|numeric|min:0',
            'buyer_name' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        $data['tenant_id'] = app(\App\Core\Services\TenantService::class)->getTenantId();
        $harvest = $this->harvestRepo->create($data);

        // Update metrics
        $this->budidayaService->updateMetrics($data['cycle_id']);

        return response()->json(['data' => $harvest], 201);
    }

    public function destroy($id)
    {
        $this->harvestRepo->delete($id);
        return response()->json(null, 204);
    }
}
