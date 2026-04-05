<?php

namespace App\Modules\Retail\Controllers;

use App\Modules\Retail\Services\CustomerService;
use Illuminate\Http\Request;

class CustomerController extends BaseRetailController
{
    protected CustomerService $service;

    public function __construct(CustomerService $service)
    {
        $this->service = $service;
    }

    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 15);
        $customers = $this->service->listCustomers((int)$perPage);
        return $this->successResponse($customers);
    }

    public function show($id)
    {
        $customer = $this->service->getCustomer($id);
        if (!$customer) return $this->errorResponse('Customer not found', 404);
        return $this->successResponse($customer);
    }

    public function store(Request $request)
    {
        $tenantId = $this->getTenantId($request);
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
        ]);

        $data['tenant_id'] = $tenantId;
        
        $customer = $this->service->createCustomer($data);
        return $this->successResponse($customer, 'Customer created successfully', 201);
    }

    public function update(Request $request, $id)
    {
        $data = $request->validate([
            'name' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
        ]);

        $customer = $this->service->updateCustomer($id, $data);
        if (!$customer) return $this->errorResponse('Failed to update customer or not found');
        
        return $this->successResponse(null, 'Customer updated successfully');
    }

    public function destroy($id)
    {
        $success = $this->service->deleteCustomer($id);
        if (!$success) return $this->errorResponse('Failed to delete customer or not found');
        
        return $this->successResponse(null, 'Customer deleted successfully');
    }
}
