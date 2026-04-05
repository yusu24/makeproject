<?php

namespace App\Modules\Budidaya\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Budidaya\Repositories\BudidayaMonitoringRepository;
use App\Modules\Budidaya\Services\BudidayaService;
use Illuminate\Http\Request;

class BudidayaMonitoringController extends Controller
{
    protected $monitoringRepo;
    protected $budidayaService;

    public function __construct(BudidayaMonitoringRepository $monitoringRepo, BudidayaService $budidayaService)
    {
        $this->monitoringRepo = $monitoringRepo;
        $this->budidayaService = $budidayaService;
    }

    public function index(Request $request)
    {
        \Illuminate\Support\Facades\Log::info('Index Monitoring Request:', $request->all());
        $cycleId = $request->query('cycle_id');
        if (!$cycleId) {
            return response()->json(['message' => 'cycle_id is required'], 400);
        }
        return response()->json(['data' => $this->monitoringRepo->getByCycle($cycleId)]);
    }

    public function store(Request $request)
    {
        \Illuminate\Support\Facades\Log::info('Store Monitoring Request:', $request->all());
        $data = $request->validate([
            'cycle_id' => 'required|exists:budidaya_cycles,id',
            'date' => 'required|date',
            'feed_quantity' => 'nullable|numeric|min:0',
            'feed_product_id' => 'nullable|exists:budidaya_products,id',
            'mortality' => 'nullable|integer|min:0',
            'average_weight' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        $data['tenant_id'] = app(\App\Core\Services\TenantService::class)->getTenantId();
        $monitoring = $this->monitoringRepo->create($data);

        // Update metrics
        $this->budidayaService->updateMetrics($data['cycle_id']);

        return response()->json(['data' => $monitoring], 201);
    }

    public function destroy($id)
    {
        $this->monitoringRepo->delete($id);
        return response()->json(null, 204);
    }
}
