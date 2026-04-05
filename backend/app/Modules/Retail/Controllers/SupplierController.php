<?php

namespace App\Modules\Retail\Controllers;

use App\Modules\Retail\Services\SupplierService;
use Illuminate\Http\Request;

class SupplierController extends BaseRetailController
{
    protected SupplierService $service;

    public function __construct(SupplierService $service)
    {
        $this->service = $service;
    }

    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 15);
        $suppliers = $this->service->listSuppliers((int)$perPage);
        return $this->successResponse($suppliers);
    }

    public function show(string $id)
    {
        $supplier = $this->service->getSupplier($id);
        if (!$supplier) return $this->errorResponse('Supplier not found', 404);
        return $this->successResponse($supplier);
    }

    public function store(Request $request)
    {
        $tenantId = $this->getTenantId($request);
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'contact' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
            'status' => 'in:Active,Inactive'
        ]);

        $data['tenant_id'] = $tenantId;
        
        $supplier = $this->service->createSupplier($data);
        return $this->successResponse($supplier, 'Supplier created successfully', 201);
    }

    public function update(Request $request, string $id)
    {
        $data = $request->validate([
            'name' => 'nullable|string|max:255',
            'contact' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
            'status' => 'in:Active,Inactive'
        ]);

        $supplier = $this->service->updateSupplier($id, $data);
        if (!$supplier) return $this->errorResponse('Failed to update supplier or not found');
        
        return $this->successResponse(null, 'Supplier updated successfully');
    }

    public function destroy(string $id)
    {
        $success = $this->service->deleteSupplier($id);
        if (!$success) return $this->errorResponse('Failed to delete supplier or not found');
        
        return $this->successResponse(null, 'Supplier deleted successfully');
    }
}
