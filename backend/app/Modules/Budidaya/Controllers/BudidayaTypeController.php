<?php

namespace App\Modules\Budidaya\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Budidaya\Repositories\BudidayaTypeRepository;
use Illuminate\Http\Request;

class BudidayaTypeController extends Controller
{
    protected $typeRepo;

    public function __construct(BudidayaTypeRepository $typeRepo)
    {
        $this->typeRepo = $typeRepo;
    }

    public function index()
    {
        return response()->json(['data' => $this->typeRepo->getAll()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'required|in:fish,livestock',
            'icon' => 'nullable|string',
            'description' => 'nullable|string',
        ]);
        
        $data['tenant_id'] = app(\App\Core\Services\TenantService::class)->getTenantId();

        return response()->json(['data' => $this->typeRepo->create($data)], 201);
    }

    public function show($id)
    {
        return response()->json(['data' => $this->typeRepo->findById($id)]);
    }

    public function update(Request $request, $id)
    {
        $data = $request->validate([
            'name' => 'sometimes|string|max:255',
            'category' => 'sometimes|in:fish,livestock',
            'icon' => 'nullable|string',
            'description' => 'nullable|string',
        ]);

        return response()->json(['data' => $this->typeRepo->update($id, $data)]);
    }

    public function destroy($id)
    {
        $this->typeRepo->delete($id);
        return response()->json(null, 204);
    }
}
