<?php

namespace App\Http\Controllers\Admin\Api;

use App\Http\Controllers\Controller;
use App\Core\Models\SubscriptionPlan;
use Illuminate\Http\Request;

class SubscriptionPlanController extends Controller
{
    /**
     * Display a listing of the plans.
     */
    public function index()
    {
        $plans = SubscriptionPlan::orderBy('price', 'asc')->get();
        return response()->json($plans);
    }

    /**
     * Store a newly created plan.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'duration_days' => 'required|integer|min:1',
            'price' => 'required|numeric|min:0',
            'max_staff' => 'required|integer|min:1',
            'features_json' => 'nullable|array',
        ]);

        $plan = SubscriptionPlan::create($validated);

        return response()->json(['message' => 'Plan created successfully', 'plan' => $plan], 201);
    }

    /**
     * Update the specified plan.
     */
    public function update(Request $request, $id)
    {
        $plan = SubscriptionPlan::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'duration_days' => 'required|integer|min:1',
            'price' => 'required|numeric|min:0',
            'max_staff' => 'required|integer|min:1',
            'features_json' => 'nullable|array',
        ]);

        $plan->update($validated);

        return response()->json(['message' => 'Plan updated successfully', 'plan' => $plan]);
    }

    /**
     * Remove the specified plan.
     */
    public function destroy($id)
    {
        $plan = SubscriptionPlan::findOrFail($id);
        
        // Ensure no tenants are actively using this plan before deleting
        if ($plan->tenants()->count() > 0) {
            return response()->json(['message' => 'Cannot delete plan because it is currently used by tenants.'], 400);
        }

        $plan->delete();

        return response()->json(['message' => 'Plan deleted successfully']);
    }
}
