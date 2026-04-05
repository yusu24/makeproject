<?php

namespace App\Modules\Budidaya\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Budidaya\Repositories\BudidayaCostRepository;
use Illuminate\Http\Request;

class BudidayaCostController extends Controller
{
    protected $costRepo;

    public function __construct(BudidayaCostRepository $costRepo)
    {
        $this->costRepo = $costRepo;
    }

    public function index(Request $request)
    {
        $cycleId = $request->query('cycle_id');
        if (!$cycleId) {
            return response()->json(['message' => 'cycle_id is required'], 400);
        }
        return response()->json(['data' => $this->costRepo->getByCycle($cycleId)]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'cycle_id' => 'required|exists:budidaya_cycles,id',
            'date' => 'required|date',
            'category' => 'required|string',
            'amount' => 'required|numeric|min:0',
            'description' => 'nullable|string',
        ]);

        $data['tenant_id'] = app(\App\Core\Services\TenantService::class)->getTenantId();

        return response()->json(['data' => $this->costRepo->create($data)], 201);
    }

    public function destroy($id)
    {
        $this->costRepo->delete($id);
        return response()->json(null, 204);
    }
}
