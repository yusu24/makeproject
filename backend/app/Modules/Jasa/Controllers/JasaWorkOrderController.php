<?php

namespace App\Modules\Jasa\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Jasa\Repositories\JasaWorkOrderRepository;
use Illuminate\Http\Request;

class JasaWorkOrderController extends Controller
{
    public function __construct(protected JasaWorkOrderRepository $repo) {}

    public function index(Request $request)
    {
        $filters = $request->only(['status']);
        return response()->json($this->repo->getAll($filters));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'customer_id' => 'required|exists:jasa_customers,id',
            'employee_id' => 'nullable|exists:jasa_employees,id',
            'transaction_id' => 'nullable|exists:jasa_transactions,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'estimated_completion' => 'nullable|date',
            'technician_notes' => 'nullable|string',
        ]);
        return response()->json(['data' => $this->repo->create($data)], 201);
    }

    public function update(Request $request, string $id)
    {
        $data = $request->validate([
            'employee_id' => 'nullable|exists:jasa_employees,id',
            'status' => 'sometimes|in:pending,in_progress,waiting_parts,completed,canceled',
            'progress_percent' => 'sometimes|integer|min:0|max:100',
            'estimated_completion' => 'nullable|date',
            'technician_notes' => 'nullable|string',
        ]);
        return response()->json(['data' => $this->repo->update($id, $data)]);
    }

    public function destroy(string $id)
    {
        $this->repo->delete($id);
        return response()->json(null, 204);
    }
}
