<?php

namespace App\Modules\Retail\Controllers;

use App\Modules\Retail\Services\SaleService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class SaleReturnController extends BaseRetailController
{
    public function __construct(protected SaleService $saleService) {}

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'sale_id' => 'required|exists:retail_sales,id',
            'total_refund' => 'required|numeric|min:0',
            'refund_method' => 'nullable|string|in:Cash,Store Credit',
            'reason' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:retail_products,id',
            'items.*.qty' => 'required|integer|min:1',
        ]);

        try {
            $saleReturn = $this->saleService->processReturn($data);
            return $this->successResponse($saleReturn, 'Sale return processed successfully', 201);
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }
}
