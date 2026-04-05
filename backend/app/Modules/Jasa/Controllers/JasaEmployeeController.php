<?php

namespace App\Modules\Jasa\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Jasa\Repositories\JasaEmployeeRepository;
use Illuminate\Http\Request;

class JasaEmployeeController extends Controller
{
    public function __construct(protected JasaEmployeeRepository $repo) {}

    public function index(Request $request)
    {
        $activeOnly = $request->boolean('active_only');
        return response()->json(['data' => $this->repo->getAll($activeOnly)]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:30',
            'email' => 'nullable|email',
            'role' => 'nullable|in:staff,manager,technician',
            'commission_percent' => 'nullable|numeric|min:0|max:100',
            'base_salary' => 'nullable|numeric|min:0',
            'is_active' => 'boolean',
        ]);
        return response()->json(['data' => $this->repo->create($data)], 201);
    }

    public function update(Request $request, string $id)
    {
        $data = $request->validate([
            'name' => 'sometimes|string|max:255',
            'phone' => 'nullable|string|max:30',
            'email' => 'nullable|email',
            'role' => 'nullable|in:staff,manager,technician',
            'commission_percent' => 'nullable|numeric|min:0|max:100',
            'base_salary' => 'nullable|numeric|min:0',
            'is_active' => 'boolean',
        ]);
        return response()->json(['data' => $this->repo->update($id, $data)]);
    }

    public function destroy(string $id)
    {
        $this->repo->delete($id);
        return response()->json(null, 204);
    }
}
