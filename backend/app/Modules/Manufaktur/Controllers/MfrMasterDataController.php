<?php

namespace App\Modules\Manufaktur\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Manufaktur\Repositories\MfrMasterDataRepository;
use Illuminate\Http\Request;

class MfrMasterDataController extends Controller
{
    public function __construct(protected MfrMasterDataRepository $repo) {}

    // ── Suppliers ─────────────────────────────────────────────────────────
    public function indexSuppliers(Request $request)
    {
        return response()->json(['data' => $this->repo->getSuppliers($request->only(['search']))]);
    }

    public function storeSupplier(Request $request)
    {
        $data = $request->validate([
            'name'    => 'required|string|max:255',
            'phone'   => 'nullable|string|max:30',
            'email'   => 'nullable|email|max:255',
            'address' => 'nullable|string',
            'notes'   => 'nullable|string',
        ]);
        return response()->json(['data' => $this->repo->createSupplier($data)], 201);
    }

    public function updateSupplier(Request $request, string $id)
    {
        $data = $request->validate([
            'name'      => 'sometimes|string|max:255',
            'phone'     => 'nullable|string|max:30',
            'email'     => 'nullable|email|max:255',
            'address'   => 'nullable|string',
            'notes'     => 'nullable|string',
            'is_active' => 'sometimes|boolean',
        ]);
        return response()->json(['data' => $this->repo->updateSupplier($id, $data)]);
    }

    public function destroySupplier(string $id)
    {
        $this->repo->deleteSupplier($id);
        return response()->json(null, 204);
    }

    // ── Raw Materials ─────────────────────────────────────────────────────
    public function indexRawMaterials(Request $request)
    {
        return response()->json(['data' => $this->repo->getRawMaterials($request->only(['search', 'low_stock']))]);
    }

    public function storeRawMaterial(Request $request)
    {
        $data = $request->validate([
            'name'                => 'required|string|max:255',
            'unit'                => 'required|string|max:20',
            'supplier_id'         => 'nullable|exists:mfr_suppliers,id',
            'last_purchase_price' => 'nullable|numeric|min:0',
            'reorder_point'       => 'nullable|numeric|min:0',
            'notes'               => 'nullable|string',
        ]);
        return response()->json(['data' => $this->repo->createRawMaterial($data)], 201);
    }

    public function updateRawMaterial(Request $request, string $id)
    {
        $data = $request->validate([
            'name'                => 'sometimes|string|max:255',
            'unit'                => 'sometimes|string|max:20',
            'supplier_id'         => 'nullable|exists:mfr_suppliers,id',
            'last_purchase_price' => 'nullable|numeric|min:0',
            'reorder_point'       => 'nullable|numeric|min:0',
            'stock_qty'           => 'sometimes|numeric|min:0',
            'notes'               => 'nullable|string',
            'is_active'           => 'sometimes|boolean',
        ]);
        return response()->json(['data' => $this->repo->updateRawMaterial($id, $data)]);
    }

    public function destroyRawMaterial(string $id)
    {
        $this->repo->deleteRawMaterial($id);
        return response()->json(null, 204);
    }

    // ── Finished Products ─────────────────────────────────────────────────
    public function indexFinishedProducts(Request $request)
    {
        return response()->json(['data' => $this->repo->getFinishedProducts($request->only(['search']))]);
    }

    public function storeFinishedProduct(Request $request)
    {
        $data = $request->validate([
            'name'          => 'required|string|max:255',
            'sku'           => 'nullable|string|max:100',
            'category'      => 'nullable|string|max:100',
            'unit'          => 'required|string|max:20',
            'selling_price' => 'required|numeric|min:0',
            'notes'         => 'nullable|string',
        ]);
        return response()->json(['data' => $this->repo->createFinishedProduct($data)], 201);
    }

    public function updateFinishedProduct(Request $request, string $id)
    {
        $data = $request->validate([
            'name'          => 'sometimes|string|max:255',
            'sku'           => 'nullable|string|max:100',
            'category'      => 'nullable|string|max:100',
            'unit'          => 'sometimes|string|max:20',
            'selling_price' => 'sometimes|numeric|min:0',
            'notes'         => 'nullable|string',
            'is_active'     => 'sometimes|boolean',
        ]);
        return response()->json(['data' => $this->repo->updateFinishedProduct($id, $data)]);
    }

    public function destroyFinishedProduct(string $id)
    {
        $this->repo->deleteFinishedProduct($id);
        return response()->json(null, 204);
    }

    // ── BOM ───────────────────────────────────────────────────────────────
    public function showBom(string $productId)
    {
        return response()->json(['data' => $this->repo->getBom($productId)]);
    }

    public function saveBom(Request $request, string $productId)
    {
        $data = $request->validate([
            'waste_percent'            => 'nullable|numeric|min:0|max:100',
            'notes'                    => 'nullable|string',
            'items'                    => 'required|array|min:1',
            'items.*.raw_material_id'  => 'required|exists:mfr_raw_materials,id',
            'items.*.qty_per_unit'     => 'required|numeric|min:0.0001',
        ]);
        return response()->json(['data' => $this->repo->saveBom($productId, $data)]);
    }
}
