<?php

namespace App\Modules\Manufaktur\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Manufaktur\Repositories\MfrSalesRepository;
use Illuminate\Http\Request;

class MfrSalesController extends Controller
{
    public function __construct(protected MfrSalesRepository $repo) {}

    public function index(Request $request)
    {
        return response()->json(['data' => $this->repo->getAll($request->only(['status']))]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'customer_name'                  => 'required|string|max:255',
            'customer_phone'                 => 'nullable|string|max:30',
            'order_date'                     => 'nullable|date',
            'notes'                          => 'nullable|string',
            'items'                          => 'required|array|min:1',
            'items.*.finished_product_id'    => 'required|exists:mfr_finished_products,id',
            'items.*.qty'                    => 'required|numeric|min:0.0001',
            'items.*.unit_price'             => 'required|numeric|min:0',
        ]);
        return response()->json(['data' => $this->repo->create($data)], 201);
    }

    public function update(Request $request, string $id)
    {
        $data = $request->validate([
            'customer_name'  => 'sometimes|string|max:255',
            'customer_phone' => 'nullable|string|max:30',
            'status'         => 'sometimes|in:draft,confirmed,shipped,done,canceled',
            'notes'          => 'nullable|string',
        ]);
        return response()->json(['data' => $this->repo->update($id, $data)]);
    }

    public function ship(string $id)
    {
        return response()->json(['data' => $this->repo->ship($id)]);
    }

    public function destroy(string $id)
    {
        $this->repo->delete($id);
        return response()->json(null, 204);
    }
}
