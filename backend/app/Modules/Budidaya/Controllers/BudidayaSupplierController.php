<?php

namespace App\Modules\Budidaya\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Budidaya\Repositories\BudidayaSupplierRepository;
use Illuminate\Http\Request;

class BudidayaSupplierController extends Controller
{
    protected $supplierRepo;

    public function __construct(BudidayaSupplierRepository $supplierRepo)
    {
        $this->supplierRepo = $supplierRepo;
    }

    public function index()
    {
        return response()->json(['data' => $this->supplierRepo->getAll()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'contact' => 'nullable|string|max:50',
            'address' => 'nullable|string',
            'type' => 'nullable|string',
        ]);

        $data['tenant_id'] = app(\App\Core\Services\TenantService::class)->getTenantId();

        return response()->json(['data' => $this->supplierRepo->create($data)], 201);
    }

    public function update(Request $request, $id)
    {
        $data = $request->validate([
            'name' => 'sometimes|string|max:255',
            'contact' => 'nullable|string|max:50',
            'address' => 'nullable|string',
            'type' => 'nullable|string',
        ]);

        return response()->json(['data' => $this->supplierRepo->update($id, $data)]);
    }

    public function destroy($id)
    {
        $this->supplierRepo->delete($id);
        return response()->json(null, 204);
    }
}
