<?php

namespace App\Modules\Retail\Controllers;

use App\Modules\Retail\Services\StockAdjustmentService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class StockAdjustmentController extends BaseRetailController
{
    public function __construct(protected StockAdjustmentService $service) {}

    public function index(Request $request): JsonResponse
    {
        $perPage = $request->get('per_page', 15);
        $adjustments = $this->service->listAdjustments((int)$perPage);
        return $this->successResponse($adjustments);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'product_id' => 'required|exists:retail_products,id',
            'type' => 'required|in:OPNAME,ADJUSTMENT',
            'physical_stock' => 'required|integer|min:0',
            'notes' => 'nullable|string',
        ]);

        try {
            $adjustment = $this->service->processAdjustment($data);
            return $this->successResponse($adjustment, 'Stock adjustment processed successfully', 201);
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }
}
