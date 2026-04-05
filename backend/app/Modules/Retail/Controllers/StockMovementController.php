<?php

namespace App\Modules\Retail\Controllers;

use App\Modules\Retail\Services\StockMovementService;
use Illuminate\Http\Request;

class StockMovementController extends BaseRetailController
{
    protected StockMovementService $service;

    public function __construct(StockMovementService $service)
    {
        $this->service = $service;
    }

    public function index()
    {
        $movements = $this->service->listMovements();
        return $this->successResponse($movements);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'product_id' => 'required|exists:retail_products,id',
            'type' => 'required|in:IN,OUT,ADJ',
            'quantity' => 'required|integer',
            'description' => 'nullable|string',
            'reference_type' => 'nullable|string',
            'reference_id' => 'nullable|string',
        ]);

        $data['tenant_id'] = $this->getTenantId($request);
        
        $movement = $this->service->recordMovement($data);
        return $this->successResponse($movement, 'Stock movement recorded successfully', 201);
    }
}
