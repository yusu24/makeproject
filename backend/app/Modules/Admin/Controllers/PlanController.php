<?php

namespace App\Modules\Admin\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Tenant\Models\SubscriptionPlan;
use Illuminate\Http\Request;

class PlanController extends Controller
{
    public function index()
    {
        $plans = SubscriptionPlan::all();
        return response()->json($plans);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'user_limit' => 'required|integer|min:1',
            'transaction_limit' => 'required|integer|min:1',
            'storage_limit' => 'required|integer|min:1',
            'is_active' => 'boolean'
        ]);

        $plan = SubscriptionPlan::create($validated);
        return response()->json(['message' => 'Plan created successfully', 'plan' => $plan], 201);
    }

    public function update(Request $request, $id)
    {
        $plan = SubscriptionPlan::findOrFail($id);
        
        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'price' => 'sometimes|numeric|min:0',
            'user_limit' => 'sometimes|integer|min:1',
            'transaction_limit' => 'sometimes|integer|min:1',
            'storage_limit' => 'sometimes|integer|min:1',
            'is_active' => 'sometimes|boolean'
        ]);

        $plan->update($validated);
        return response()->json(['message' => 'Plan updated successfully', 'plan' => $plan]);
    }

    public function destroy($id)
    {
        $plan = SubscriptionPlan::findOrFail($id);
        $plan->delete();

        return response()->json(['message' => 'Plan deleted successfully']);
    }
}
