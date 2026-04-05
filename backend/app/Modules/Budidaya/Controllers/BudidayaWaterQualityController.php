<?php

namespace App\Modules\Budidaya\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Budidaya\Repositories\BudidayaWaterQualityRepository;
use Illuminate\Http\Request;

class BudidayaWaterQualityController extends Controller
{
    protected $waterQualityRepo;

    public function __construct(BudidayaWaterQualityRepository $waterQualityRepo)
    {
        $this->waterQualityRepo = $waterQualityRepo;
    }

    public function index(Request $request)
    {
        $cycleId = $request->query('cycle_id');
        if (!$cycleId) {
            return response()->json(['message' => 'cycle_id is required'], 400);
        }
        return response()->json(['data' => $this->waterQualityRepo->getByCycle($cycleId)]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'cycle_id' => 'required|exists:budidaya_cycles,id',
            'date' => 'required|date',
            'ph' => 'nullable|numeric|between:0,14',
            'temperature' => 'nullable|numeric',
            'do' => 'nullable|numeric',
            'notes' => 'nullable|string',
        ]);

        $data['tenant_id'] = app(\App\Core\Services\TenantService::class)->getTenantId();

        return response()->json(['data' => $this->waterQualityRepo->create($data)], 201);
    }

    public function destroy($id)
    {
        $this->waterQualityRepo->delete($id);
        return response()->json(null, 204);
    }
}
