<?php

namespace App\Modules\Retail\Controllers;

use App\Modules\Retail\Services\ProductService;
use Illuminate\Http\Request;

class ProductController extends BaseRetailController
{
    protected ProductService $service;

    public function __construct(ProductService $service)
    {
        $this->service = $service;
    }

    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 15);
        $products = $this->service->listProducts((int)$perPage);
        return $this->successResponse($products);
    }

    public function getLowStock(Request $request)
    {
        $limit = $request->get('limit', 5);
        $products = $this->service->getLowStockProducts((int)$limit);
        return $this->successResponse($products);
    }

    public function show($id)
    {
        $product = $this->service->getProduct($id);
        if (!$product) return $this->errorResponse('Product not found', 404);
        return $this->successResponse($product);
    }

    public function store(Request $request)
    {
        $tenantId = $this->getTenantId($request);
        $data = $request->validate([
            'category_id' => 'nullable|exists:retail_categories,id',
            'name' => 'required|string|max:255',
            'sku' => [
                'required', 
                'string', 
                'max:255',
                \Illuminate\Validation\Rule::unique('retail_products')->where('tenant_id', $tenantId)
            ],
            'barcode' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'cost' => 'required|numeric|min:0',
            'stock' => 'nullable|integer|min:0',
            'min_stock' => 'nullable|integer|min:0',
            'unit' => 'nullable|string|max:50',
            'status' => 'nullable|in:Active,Inactive,Draft,Archived',
        ]);

        if ($request->hasFile('image_file')) {
            $path = $request->file('image_file')->store('products', 'public');
            $data['image'] = $path;
        }

        $data['tenant_id'] = $tenantId;
        
        $product = $this->service->createProduct($data);
        return $this->successResponse($product, 'Product created successfully', 201);
    }

    public function update(Request $request, $id)
    {
        $tenantId = $this->getTenantId($request);
        $data = $request->validate([
            'category_id' => 'nullable|exists:retail_categories,id',
            'name' => 'nullable|string|max:255',
            'sku' => [
                'nullable', 
                'string', 
                'max:255',
                \Illuminate\Validation\Rule::unique('retail_products')->where('tenant_id', $tenantId)->ignore($id)
            ],
            'barcode' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'price' => 'nullable|numeric|min:0',
            'cost' => 'nullable|numeric|min:0',
            'stock' => 'nullable|integer|min:0',
            'min_stock' => 'nullable|integer|min:0',
            'unit' => 'nullable|string|max:50',
            'status' => 'nullable|in:Active,Inactive,Draft,Archived',
        ]);

        if ($request->hasFile('image_file')) {
            $path = $request->file('image_file')->store('products', 'public');
            $data['image'] = $path;
        }

        $success = $this->service->updateProduct($id, $data);
        if (!$success) return $this->errorResponse('Failed to update product or not found');
        
        return $this->successResponse(null, 'Product updated successfully');
    }

    public function destroy($id)
    {
        $success = $this->service->deleteProduct($id);
        if (!$success) return $this->errorResponse('Failed to delete product or not found');
        
        return $this->successResponse(null, 'Product deleted successfully');
    }
}
