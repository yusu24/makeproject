<?php

namespace App\Http\Controllers\Admin\Api;

use App\Http\Controllers\Controller;
use App\Core\Models\User;
use App\Core\Models\Tenant;
use App\Core\Models\SubscriptionPlan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminDashboardController extends Controller
{
    public function stats()
    {
        $totalUsers = User::count();
        $totalTenants = Tenant::count();
        $activeTenants = Tenant::where('status', 'active')->count();
        $expiredTenants = Tenant::where('status', 'expired')->count();
        $suspendedTenants = Tenant::where('status', 'suspended')->count();

        // Calculate Revenue (Derived from current active subscription plans)
        $mrr = Tenant::join('subscription_plans', 'tenants.subscription_plan_id', '=', 'subscription_plans.id')
            ->where('tenants.status', 'active')
            ->sum('subscription_plans.price');

        // Revenue per category
        $revenueByCategory = Tenant::join('subscription_plans', 'tenants.subscription_plan_id', '=', 'subscription_plans.id')
            ->where('tenants.status', 'active')
            ->select('tenants.category', DB::raw('SUM(subscription_plans.price) as total_revenue'))
            ->groupBy('tenants.category')
            ->get();

        return response()->json([
            'metrics' => [
                'total_users' => $totalUsers,
                'total_tenants' => $totalTenants,
                'active_tenants' => $activeTenants,
                'expired_tenants' => $expiredTenants,
                'suspended_tenants' => $suspendedTenants,
                'mrr' => $mrr,
            ],
            'revenue_by_category' => $revenueByCategory,
            'growth_data' => Tenant::select(
                DB::raw('DATE_FORMAT(created_at, "%b") as month'),
                DB::raw('COUNT(*) as tenants'),
                DB::raw('SUM((SELECT price FROM subscription_plans WHERE id = tenants.subscription_plan_id)) as revenue')
            )
            ->where('created_at', '>=', now()->subMonths(6))
            ->groupBy('month')
            ->orderBy(DB::raw('MIN(created_at)'))
            ->get()
        ]);
    }

    public function tenants()
    {
        $tenants = Tenant::with(['owner', 'subscriptionPlan'])
            ->latest()
            ->paginate(50);

        return response()->json($tenants);
    }

    public function users()
    {
        $users = User::withCount('tenants')
            ->latest()
            ->paginate(50);

        return response()->json($users);
    }
}
