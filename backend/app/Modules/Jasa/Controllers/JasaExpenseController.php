<?php

namespace App\Modules\Jasa\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Jasa\Repositories\JasaExpenseRepository;
use Illuminate\Http\Request;

class JasaExpenseController extends Controller
{
    public function __construct(protected JasaExpenseRepository $repo) {}

    public function index(Request $request)
    {
        $filters = $request->only(['category', 'date_from', 'date_to']);
        return response()->json($this->repo->getAll($filters));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'category' => 'required|in:operasional,gaji,alat,lainnya',
            'description' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0',
            'expense_date' => 'required|date',
            'payment_method' => 'nullable|in:cash,transfer',
            'notes' => 'nullable|string',
        ]);
        return response()->json(['data' => $this->repo->create($data)], 201);
    }

    public function update(Request $request, string $id)
    {
        $data = $request->validate([
            'category' => 'sometimes|in:operasional,gaji,alat,lainnya',
            'description' => 'sometimes|string|max:255',
            'amount' => 'sometimes|numeric|min:0',
            'expense_date' => 'sometimes|date',
            'payment_method' => 'nullable|in:cash,transfer',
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
