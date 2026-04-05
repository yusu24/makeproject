<?php

namespace App\Modules\Budidaya\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Budidaya\Repositories\BudidayaCycleRepository;
use App\Modules\Budidaya\Services\BudidayaService;
use Illuminate\Http\Request;

class BudidayaCycleController extends Controller
{
    protected $cycleRepo;
    protected $budidayaService;

    public function __construct(BudidayaCycleRepository $cycleRepo, BudidayaService $budidayaService)
    {
        $this->cycleRepo = $cycleRepo;
        $this->budidayaService = $budidayaService;
    }

    public function index()
    {
        return response()->json(['data' => $this->cycleRepo->getAll()]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'type_id' => 'required|exists:budidaya_types,id',
            'location_id' => 'required|exists:budidaya_locations,id',
            'name' => 'required|string|max:255',
            'start_date' => 'required|date',
            'initial_quantity' => 'required|integer|min:0',
            'initial_weight' => 'required|numeric|min:0',
            'target_weight' => 'nullable|numeric',
            'target_harvest_date' => 'nullable|date',
            'notes' => 'nullable|string',
        ]);

        $data = $validated;
        $data['tenant_id'] = app(\App\Core\Services\TenantService::class)->getTenantId();
        $data['status'] = 'active';

        // Map frontend target_harvest_date to end_date
        if (isset($data['target_harvest_date'])) {
            $data['end_date'] = $data['target_harvest_date'];
            unset($data['target_harvest_date']);
        }

        return response()->json(['data' => $this->cycleRepo->create($data)], 201);
    }

    public function show($id)
    {
        $summary = $this->budidayaService->getCycleSummary($id);
        return response()->json(['data' => $summary]);
    }

    public function update(Request $request, $id)
    {
        $data = $request->validate([
            'name' => 'sometimes|string|max:255',
            'end_date' => 'nullable|date',
            'status' => 'sometimes|in:active,completed,cancelled',
            'notes' => 'nullable|string',
        ]);

        return response()->json(['data' => $this->cycleRepo->update($id, $data)]);
    }

    public function destroy($id)
    {
        $this->cycleRepo->delete($id);
        return response()->json(null, 204);
    }
}
