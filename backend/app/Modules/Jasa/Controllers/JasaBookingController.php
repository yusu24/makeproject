<?php

namespace App\Modules\Jasa\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Jasa\Repositories\JasaBookingRepository;
use Illuminate\Http\Request;

class JasaBookingController extends Controller
{
    public function __construct(protected JasaBookingRepository $repo) {}

    public function index(Request $request)
    {
        $filters = $request->only(['status', 'date']);
        return response()->json($this->repo->getAll($filters));
    }

    public function today()
    {
        return response()->json(['data' => $this->repo->getToday()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'customer_id' => 'required|exists:jasa_customers,id',
            'employee_id' => 'nullable|exists:jasa_employees,id',
            'scheduled_at' => 'required|date',
            'duration_minutes' => 'nullable|integer|min:15',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.service_id' => 'required|exists:jasa_services,id',
            'items.*.service_name' => 'required|string',
            'items.*.price' => 'required|numeric|min:0',
            'items.*.quantity' => 'nullable|integer|min:1',
        ]);
        return response()->json(['data' => $this->repo->create($data)], 201);
    }

    public function update(Request $request, string $id)
    {
        $data = $request->validate([
            'employee_id' => 'nullable|exists:jasa_employees,id',
            'scheduled_at' => 'sometimes|date',
            'status' => 'sometimes|in:pending,confirmed,on_process,completed,canceled',
            'notes' => 'nullable|string',
        ]);
        return response()->json(['data' => $this->repo->update($id, $data)]);
    }

    public function destroy(string $id)
    {
        $this->repo->delete($id);
        return response()->json(null, 204);
    }
}
