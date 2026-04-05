<?php

namespace App\Modules\Jasa\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Jasa\Repositories\JasaCustomerRepository;
use Illuminate\Http\Request;

class JasaCustomerController extends Controller
{
    public function __construct(protected JasaCustomerRepository $repo) {}

    public function index(Request $request)
    {
        $search = $request->get('search', '');
        return response()->json($this->repo->getAll($search));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:30',
            'email' => 'nullable|email',
            'address' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);
        return response()->json(['data' => $this->repo->create($data)], 201);
    }

    public function update(Request $request, string $id)
    {
        $data = $request->validate([
            'name' => 'sometimes|string|max:255',
            'phone' => 'nullable|string|max:30',
            'email' => 'nullable|email',
            'address' => 'nullable|string',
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
