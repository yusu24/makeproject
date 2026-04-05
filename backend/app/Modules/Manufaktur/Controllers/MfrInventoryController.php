<?php

namespace App\Modules\Manufaktur\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Manufaktur\Repositories\MfrInventoryRepository;
use Illuminate\Http\Request;

class MfrInventoryController extends Controller
{
    public function __construct(protected MfrInventoryRepository $repo) {}

    public function rawMaterials()
    {
        return response()->json(['data' => $this->repo->getRawMaterialStock()]);
    }

    public function finishedProducts()
    {
        return response()->json(['data' => $this->repo->getFinishedProductStock()]);
    }

    public function movements(Request $request)
    {
        return response()->json($this->repo->getMovements($request->only(['item_type', 'movement_type'])));
    }

    public function adjust(Request $request)
    {
        $data = $request->validate([
            'item_type' => 'required|in:raw_material,finished_product',
            'item_id'   => 'required|string',
            'qty'       => 'required|numeric',
            'unit_cost' => 'nullable|numeric|min:0',
            'notes'     => 'nullable|string',
        ]);
        return response()->json(['data' => $this->repo->adjust($data)], 201);
    }
}
