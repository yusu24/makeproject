<?php

namespace App\Http\Controllers\Admin\Api;

use App\Http\Controllers\Controller;
use App\Core\Models\Tenant;
use App\Core\Models\User;
use App\Core\Models\SubscriptionPlan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class TenantController extends Controller
{
    /**
     * Display a listing of tenants.
     */
    public function index()
    {
        $tenants = Tenant::with(['owner', 'subscriptionPlan'])
            ->latest()
            ->paginate(50);

        return response()->json($tenants);
    }

    /**
     * Store a newly created tenant and owner.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'owner_name' => 'required|string|max:255',
            'email' => 'required|email',
            'password' => 'required|string|min:8',
            'category' => 'required|string|in:Retail,Jasa,Budidaya,Manufaktur',
            'subscription_plan_id' => 'required|exists:subscription_plans,id',
        ]);

        return DB::transaction(function () use ($request) {
            // 1. Create or Find Owner
            /** @var \App\Core\Models\User $user */
            $user = User::where('email', $request->email)->first();
            
            if (!$user) {
                $user = User::create([
                    'name' => $request->owner_name,
                    'email' => $request->email,
                    'password' => Hash::make($request->password),
                    'role' => 'owner',
                    'email_verified_at' => now(),
                ]);
            }

            // 2. Create Tenant
            $plan = SubscriptionPlan::findOrFail($request->subscription_plan_id);
            
            $tenant = Tenant::create([
                'owner_id' => $user->id,
                'name' => $request->name,
                'category' => $request->category,
                'subscription_plan_id' => $plan->id,
                'status' => 'active',
                'started_at' => now(),
                'expired_at' => now()->addDays($plan->duration_days),
            ]);

            // 3. Link user to tenant in pivot table (if not already linked)
            $user->tenants()->syncWithoutDetaching([$tenant->id => ['role_in_tenant' => 'owner']]);

            return response()->json([
                'message' => 'Tenant provisioned successfully',
                'tenant' => $tenant->load(['owner', 'subscriptionPlan'])
            ], 201);
        });
    }

    /**
     * Update the specified tenant.
     */
    public function update(Request $request, $id)
    {
        $tenant = Tenant::findOrFail($id);

        $request->validate([
            'name' => 'sometimes|string|max:255',
            'category' => 'sometimes|string|in:Retail,Jasa,Budidaya,Manufaktur',
            'subscription_plan_id' => 'sometimes|exists:subscription_plans,id',
            'status' => 'sometimes|string|in:active,suspended,trial,expired',
            'expired_at' => 'sometimes|date',
        ]);

        $tenant->update($request->only([
            'name', 'category', 'subscription_plan_id', 'status', 'expired_at'
        ]));

        return response()->json([
            'message' => 'Tenant updated successfully',
            'tenant' => $tenant->load(['owner', 'subscriptionPlan'])
        ]);
    }

    /**
     * Remove the specified tenant.
     */
    public function destroy($id)
    {
        $tenant = Tenant::findOrFail($id);
        $tenant->delete();

        return response()->json(['message' => 'Tenant deleted successfully']);
    }
}
