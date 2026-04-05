<?php

namespace App\Modules\Jasa\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Jasa\Repositories\JasaServiceCategoryRepository;
use App\Modules\Jasa\Repositories\JasaServiceRepository;
use Illuminate\Http\Request;

class JasaMasterDataController extends Controller
{
    public function __construct(
        protected JasaServiceCategoryRepository $categoryRepo,
        protected JasaServiceRepository $serviceRepo
    ) {}

    // ---- Categories ----
    public function indexCategories()
    {
        return response()->json(['data' => $this->categoryRepo->getAll()]);
    }

    public function storeCategory(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'description' => 'nullable|string',
            'color' => 'nullable|string|max:20',
            'is_active' => 'boolean',
        ]);
        return response()->json(['data' => $this->categoryRepo->create($data)], 201);
    }

    public function updateCategory(Request $request, string $id)
    {
        $data = $request->validate([
            'name' => 'sometimes|string|max:100',
            'description' => 'nullable|string',
            'color' => 'nullable|string|max:20',
            'is_active' => 'boolean',
        ]);
        return response()->json(['data' => $this->categoryRepo->update($id, $data)]);
    }

    public function destroyCategory(string $id)
    {
        $this->categoryRepo->delete($id);
        return response()->json(null, 204);
    }

    // ---- Services ----
    public function indexServices(Request $request)
    {
        $activeOnly = $request->boolean('active_only');
        return response()->json(['data' => $this->serviceRepo->getAll($activeOnly)]);
    }

    public function storeService(Request $request)
    {
        $data = $request->validate([
            'category_id' => 'nullable|exists:jasa_service_categories,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'duration_minutes' => 'nullable|integer|min:1',
            'unit' => 'nullable|string|max:50',
            'is_active' => 'boolean',
        ]);
        return response()->json(['data' => $this->serviceRepo->create($data)], 201);
    }

    public function updateService(Request $request, string $id)
    {
        $data = $request->validate([
            'category_id' => 'nullable|exists:jasa_service_categories,id',
            'name' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'price' => 'sometimes|numeric|min:0',
            'duration_minutes' => 'nullable|integer|min:1',
            'unit' => 'nullable|string|max:50',
            'is_active' => 'boolean',
        ]);
        return response()->json(['data' => $this->serviceRepo->update($id, $data)]);
    }

    public function destroyService(string $id)
    {
        $this->serviceRepo->delete($id);
        return response()->json(null, 204);
    }
}
