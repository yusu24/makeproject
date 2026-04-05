<?php

namespace App\Modules\Retail\Controllers;

use App\Modules\Retail\Services\CategoryService;
use Illuminate\Http\Request;

class CategoryController extends BaseRetailController
{
    protected CategoryService $service;

    public function __construct(CategoryService $service)
    {
        $this->service = $service;
    }

    public function index()
    {
        $categories = $this->service->listCategories();
        return $this->successResponse($categories);
    }

    public function show($id)
    {
        $category = $this->service->getCategory($id);
        if (!$category) return $this->errorResponse('Category not found', 404);
        return $this->successResponse($category);
    }

    public function store(Request $request)
    {
        $tenantId = $this->getTenantId($request);
        
        // Ensure slug is generated for validation if missing
        if (!$request->has('slug') || empty($request->slug)) {
            $request->merge(['slug' => \Illuminate\Support\Str::slug($request->name)]);
        }

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'nullable|in:Active,Inactive',
            'slug' => [
                'required', 
                'string',
                \Illuminate\Validation\Rule::unique('retail_categories')->where('tenant_id', $tenantId)
            ]
        ]);

        $data['tenant_id'] = $tenantId;
        
        $category = $this->service->createCategory($data);
        return $this->successResponse($category, 'Category created successfully', 201);
    }

    public function update(Request $request, $id)
    {
        $tenantId = $this->getTenantId($request);

        // Ensure slug is generated for validation if name is changed and slug is missing
        if ($request->has('name') && (!$request->has('slug') || empty($request->slug))) {
            $request->merge(['slug' => \Illuminate\Support\Str::slug($request->name)]);
        }

        $data = $request->validate([
            'name' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'status' => 'nullable|in:Active,Inactive',
            'slug' => [
                'nullable', 
                'string',
                \Illuminate\Validation\Rule::unique('retail_categories')->where('tenant_id', $tenantId)->ignore($id)
            ]
        ]);

        $success = $this->service->updateCategory($id, $data);
        if (!$success) return $this->errorResponse('Failed to update category or not found');
        
        return $this->successResponse(null, 'Category updated successfully');
    }

    public function destroy($id)
    {
        $success = $this->service->deleteCategory($id);
        if (!$success) return $this->errorResponse('Failed to delete category or not found');
        
        return $this->successResponse(null, 'Category deleted successfully');
    }
}
