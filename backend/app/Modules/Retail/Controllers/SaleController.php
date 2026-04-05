<?php

namespace App\Modules\Retail\Controllers;

use App\Modules\Retail\Services\SaleService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Exception;

class SaleController extends BaseRetailController
{
    public function __construct(protected SaleService $saleService) {}

    public function index(Request $request): JsonResponse
    {
        $perPage = $request->get('per_page', 15);
        $sales = $this->saleService->listSales((int)$perPage);
        return $this->successResponse($sales);
    }

    public function recent(Request $request): JsonResponse
    {
        $limit = $request->get('limit', 5);
        $sales = $this->saleService->getRecentSales((int)$limit);
        return $this->successResponse($sales);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:retail_products,id',
            'items.*.qty' => 'required|integer|min:1',
            'items.*.price' => 'required|numeric|min:0',
            'subtotal' => 'required|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
            'tax' => 'nullable|numeric|min:0',
            'total' => 'required|numeric|min:0',
            'status' => 'required|in:PENDING,COMPLETED',
            'customer_id' => 'required_if:payment_method,Tempo|nullable|exists:retail_customers,id',
        ]);

        try {
            $sale = $this->saleService->processSale($request->all());
            return $this->successResponse($sale, 'Transaction processed successfully', 201);
        } catch (Exception $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }
    public function recordPayment(Request $request, $id): JsonResponse
    {
        $request->validate([
            'amount' => 'required|numeric|min:0',
            'payment_method' => 'string|in:Cash,Bank',
        ]);

        try {
            $sale = $this->saleService->recordPayment(
                $id, 
                (float)$request->amount, 
                $request->get('payment_method', 'Cash')
            );
            return $this->successResponse($sale, 'Payment recorded successfully');
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Failed to record payment: ' . $e->getMessage()
            ], 400);
        }
    }
}
