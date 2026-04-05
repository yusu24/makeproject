<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Core\Models\Tenant;
use App\Core\Models\SubscriptionPlan;
use App\Core\Models\User;
use Illuminate\Http\Request;

class TenantController extends Controller
{
    public function index()
    {
        $tenants = Tenant::with(['owner', 'subscriptionPlan'])->latest()->get();
        return view('admin.tenants.index', compact('tenants'));
    }

    public function create()
    {
        $owners = User::where('role', 'owner')->get();
        $plans = SubscriptionPlan::all();
        return view('admin.tenants.create', compact('owners', 'plans'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'owner_id' => 'required|exists:users,id',
            'category' => 'required|in:retail,budidaya,jasa,manufaktur',
            'subscription_plan_id' => 'required|exists:subscription_plans,id',
            'status' => 'required|in:active,suspended,expired',
        ]);

        Tenant::create($validated);

        return redirect()->route('admin.tenants.index')->with('success', 'Tenant created successfully.');
    }

    public function edit(Tenant $tenant)
    {
        $owners = User::where('role', 'owner')->get();
        $plans = SubscriptionPlan::all();
        return view('admin.tenants.edit', compact('tenant', 'owners', 'plans'));
    }

    public function update(Request $request, Tenant $tenant)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'owner_id' => 'required|exists:users,id',
            'category' => 'required|in:retail,budidaya,jasa,manufaktur',
            'subscription_plan_id' => 'required|exists:subscription_plans,id',
            'status' => 'required|in:active,suspended,expired',
        ]);

        $tenant->update($validated);

        return redirect()->route('admin.tenants.index')->with('success', 'Tenant updated successfully.');
    }

    public function destroy(Tenant $tenant)
    {
        $tenant->delete();
        return redirect()->route('admin.tenants.index')->with('success', 'Tenant deleted successfully.');
    }
}
