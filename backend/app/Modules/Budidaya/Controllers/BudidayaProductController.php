<?php

namespace App\Modules\Budidaya\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Budidaya\Repositories\BudidayaProductRepository;
use Illuminate\Http\Request;

class BudidayaProductController extends Controller
{
    protected $productRepo;

    public function __construct(BudidayaProductRepository $productRepo)
    {
        $this->productRepo = $productRepo;
    }

    public function index()
    {
        return response()->json(['data' => $this->productRepo->getAll()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:feed,medicine,vitamin,other',
            'unit' => 'required|string|max:50',
            'current_stock' => 'nullable|numeric',
            'min_stock' => 'nullable|numeric',
        ]);

        $data['tenant_id'] = app(\App\Core\Services\TenantService::class)->getTenantId();

        return response()->json(['data' => $this->productRepo->create($data)], 201);
    }

    public function update(Request $request, $id)
    {
        $data = $request->validate([
            'name' => 'sometimes|string|max:255',
            'type' => 'sometimes|in:feed,medicine,vitamin,other',
            'unit' => 'sometimes|string|max:50',
            'current_stock' => 'nullable|numeric',
            'min_stock' => 'nullable|numeric',
        ]);

        return response()->json(['data' => $this->productRepo->update($id, $data)]);
    }

    public function destroy($id)
    {
        $this->productRepo->delete($id);
        return response()->json(null, 204);
    }
}
