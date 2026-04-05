<?php

namespace App\Modules\Retail\Controllers;

use App\Modules\Retail\Models\Expense;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ExpenseController extends BaseRetailController
{
    public function index(Request $request): JsonResponse
    {
        $expenses = Expense::latest()->paginate($request->get('per_page', 15));
        return $this->successResponse($expenses);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'category' => 'required|string',
            'amount' => 'required|numeric|min:0',
            'date' => 'required|date',
            'description' => 'nullable|string',
            'payment_method' => 'nullable|string',
        ]);

        $data['tenant_id'] = $this->getTenantId($request);
        
        $expense = Expense::create($data);
        return $this->successResponse($expense, 'Expense recorded successfully', 201);
    }

    public function destroy($id): JsonResponse
    {
        $expense = Expense::findOrFail($id);
        $expense->delete();
        return $this->successResponse(null, 'Expense deleted successfully');
    }
}
