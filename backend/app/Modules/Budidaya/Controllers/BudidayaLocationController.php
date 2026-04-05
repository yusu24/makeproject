<?php

namespace App\Modules\Budidaya\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Budidaya\Repositories\BudidayaLocationRepository;
use Illuminate\Http\Request;

class BudidayaLocationController extends Controller
{
    protected $locationRepo;

    public function __construct(BudidayaLocationRepository $locationRepo)
    {
        $this->locationRepo = $locationRepo;
    }

    public function index()
    {
        return response()->json(['data' => $this->locationRepo->getAll()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:pool,cage,stable,other',
            'capacity' => 'nullable|numeric',
            'unit' => 'nullable|string',
            'description' => 'nullable|string',
        ]);

        $data['tenant_id'] = app(\App\Core\Services\TenantService::class)->getTenantId();

        return response()->json(['data' => $this->locationRepo->create($data)], 201);
    }

    public function update(Request $request, $id)
    {
        $data = $request->validate([
            'name' => 'sometimes|string|max:255',
            'type' => 'sometimes|in:pool,cage,stable,other',
            'capacity' => 'nullable|numeric',
            'unit' => 'nullable|string',
            'description' => 'nullable|string',
        ]);

        return response()->json(['data' => $this->locationRepo->update($id, $data)]);
    }

    public function destroy($id)
    {
        $this->locationRepo->delete($id);
        return response()->json(null, 204);
    }
}
