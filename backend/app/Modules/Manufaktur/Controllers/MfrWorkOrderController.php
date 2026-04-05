<?php

namespace App\Modules\Manufaktur\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Manufaktur\Repositories\MfrWorkOrderRepository;
use Illuminate\Http\Request;

class MfrWorkOrderController extends Controller
{
    public function __construct(protected MfrWorkOrderRepository $repo) {}

    public function index(Request $request)
    {
        return response()->json(['data' => $this->repo->getAll($request->only(['status']))]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'finished_product_id' => 'required|exists:mfr_finished_products,id',
            'target_qty'          => 'required|numeric|min:0.0001',
            'start_date'          => 'nullable|date',
            'due_date'            => 'nullable|date',
            'labor_cost'          => 'nullable|numeric|min:0',
            'overhead_cost'       => 'nullable|numeric|min:0',
            'notes'               => 'nullable|string',
        ]);
        return response()->json(['data' => $this->repo->create($data)], 201);
    }

    public function update(Request $request, string $id)
    {
        $data = $request->validate([
            'target_qty'    => 'sometimes|numeric|min:0.0001',
            'due_date'      => 'nullable|date',
            'labor_cost'    => 'nullable|numeric|min:0',
            'overhead_cost' => 'nullable|numeric|min:0',
            'notes'         => 'nullable|string',
        ]);
        return response()->json(['data' => $this->repo->update($id, $data)]);
    }

    public function process(string $id)
    {
        return response()->json(['data' => $this->repo->process($id)]);
    }

    public function complete(Request $request, string $id)
    {
        $data = $request->validate([
            'produced_qty' => 'nullable|numeric|min:0',
        ]);
        return response()->json(['data' => $this->repo->complete($id, $data)]);
    }

    public function cancel(string $id)
    {
        return response()->json(['data' => $this->repo->cancel($id)]);
    }

    public function destroy(string $id)
    {
        $this->repo->delete($id);
        return response()->json(null, 204);
    }
}
