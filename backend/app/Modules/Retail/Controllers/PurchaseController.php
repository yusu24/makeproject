<?php

namespace App\Modules\Retail\Controllers;

use App\Modules\Retail\Services\PurchaseService;
use App\Modules\Retail\Models\Product;
use App\Modules\Retail\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PurchaseController extends BaseRetailController
{
    protected PurchaseService $service;

    public function __construct(PurchaseService $service)
    {
        $this->service = $service;
    }

    public function index(Request $request)
    {
        try {
            $perPage = $request->get('per_page', 15);
            $purchases = $this->service->listPurchases($perPage);
            return response()->json($purchases);
        } catch (\Exception $e) {
            Log::error("Failed to list purchases: " . $e->getMessage());
            return response()->json(['message' => 'Failed to retrieve purchases'], 500);
        }
    }

    /**
     * Get lean products and suppliers for purchase form context.
     */
    public function createContext()
    {
        try {
            $products = Product::select('id', 'name', 'price', 'cost', 'stock', 'unit')->get();
            $suppliers = Supplier::select('id', 'name')->get();
            
            return response()->json([
                'products' => $products,
                'suppliers' => $suppliers
            ]);
        } catch (\Exception $e) {
            Log::error("Failed to get purchase context: " . $e->getMessage());
            return response()->json(['message' => 'Failed to retrieve form context'], 500);
        }
    }

    public function show($id)
    {
        try {
            $purchase = $this->service->getPurchase($id);
            if (!$purchase) {
                return response()->json(['message' => 'Purchase not found'], 404);
            }
            return response()->json($purchase);
        } catch (\Exception $e) {
            Log::error("Failed to show purchase: " . $e->getMessage());
            return response()->json(['message' => 'Failed to retrieve purchase details'], 500);
        }
    }

    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'supplier_id' => 'required|string|exists:retail_suppliers,id',
                'invoice_number' => 'required|string|unique:retail_purchases,invoice_number',
                'items' => 'required|array|min:1',
                'items.*.product_id' => 'required|string|exists:retail_products,id',
                'items.*.quantity' => 'required|numeric|min:0.01',
                'items.*.cost' => 'required|numeric|min:0',
                'total' => 'required|numeric|min:0',
                'status' => 'nullable|string|in:Pending,Received,Cancelled',
                'notes' => 'nullable|string',
            ]);

            $purchase = $this->service->processPurchase($validated);
            return response()->json($purchase, 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            Log::error("Failed to store purchase: " . $e->getMessage());
            return response()->json(['message' => 'Failed to create purchase: ' . $e->getMessage()], 500);
        }
    }

    public function receive(Request $request, $id)
    {
        try {
            $purchase = $this->service->receivePurchase($id, $request->all());
            return response()->json($purchase);
        } catch (\Exception $e) {
            Log::error("Failed to receive purchase: " . $e->getMessage());
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }
    public function recordPayment(Request $request, $id)
    {
        try {
            $request->validate([
                'amount' => 'required|numeric|min:0',
                'payment_method' => 'string|in:Cash,Bank',
            ]);

            $purchase = $this->service->recordPayment(
                $id, 
                (float)$request->amount,
                $request->get('payment_method', 'Cash')
            );
            return response()->json($purchase);
        } catch (\Exception $e) {
            Log::error("Failed to record purchase payment: " . $e->getMessage());
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }
}
