<?php

namespace App\Modules\Retail\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Retail\Models\ProductDiscount;
use App\Modules\Retail\Repositories\ProductDiscountRepository;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductDiscountController extends Controller
{
    protected $repo;

    public function __construct(ProductDiscountRepository $repo)
    {
        $this->repo = $repo;
    }

    public function index(Request $request)
    {
        return response()->json([
            'data' => $this->repo->getAll($request->all())
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:retail_products,id',
            'type' => 'required|in:fixed,percent',
            'value' => 'required|numeric|min:0',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'is_active' => 'boolean'
        ]);

        $discount = $this->repo->create($validated);
        return response()->json(['data' => $discount], 201);
    }

    public function update(Request $request, $id)
    {
        $discount = ProductDiscount::where('id', $id)->firstOrFail();
        
        $validated = $request->validate([
            'type' => 'required|in:fixed,percent',
            'value' => 'required|numeric|min:0',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'is_active' => 'boolean'
        ]);

        $updated = $this->repo->update($discount, $validated);
        return response()->json(['data' => $updated]);
    }

    public function destroy($id)
    {
        $discount = ProductDiscount::where('id', $id)->firstOrFail();
        $this->repo->delete($discount);
        return response()->json(null, 204);
    }
}
