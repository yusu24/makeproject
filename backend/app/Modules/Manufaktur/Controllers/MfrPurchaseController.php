<?php

namespace App\Modules\Manufaktur\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Manufaktur\Repositories\MfrPurchaseRepository;
use Illuminate\Http\Request;

class MfrPurchaseController extends Controller
{
    public function __construct(protected MfrPurchaseRepository $repo) {}

    public function index(Request $request)
    {
        return response()->json(['data' => $this->repo->getAll($request->only(['status']))]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'supplier_id'              => 'nullable|exists:mfr_suppliers,id',
            'order_date'               => 'nullable|date',
            'expected_date'            => 'nullable|date',
            'notes'                    => 'nullable|string',
            'items'                    => 'required|array|min:1',
            'items.*.raw_material_id'  => 'required|exists:mfr_raw_materials,id',
            'items.*.qty_ordered'      => 'required|numeric|min:0.0001',
            'items.*.unit_price'       => 'required|numeric|min:0',
        ]);
        return response()->json(['data' => $this->repo->create($data)], 201);
    }

    public function update(Request $request, string $id)
    {
        $data = $request->validate([
            'supplier_id'   => 'nullable|exists:mfr_suppliers,id',
            'status'        => 'sometimes|in:draft,ordered,partial,received,canceled',
            'expected_date' => 'nullable|date',
            'notes'         => 'nullable|string',
        ]);
        return response()->json(['data' => $this->repo->update($id, $data)]);
    }

    public function receive(string $id)
    {
        return response()->json(['data' => $this->repo->receive($id)]);
    }

    public function destroy(string $id)
    {
        $this->repo->delete($id);
        return response()->json(null, 204);
    }
}
