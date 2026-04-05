<?php

namespace App\Modules\Admin\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Tenant\Models\Tenant;
use App\Modules\Account\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $totalOwners = Tenant::count();
        $suspendedOwners = Tenant::where('status', 'suspend')->count();
        $totalUsers = User::count();
        $totalRevenue = DB::table('subscriptions')
            ->join('subscription_plans', 'subscriptions.plan_id', '=', 'subscription_plans.id')
            ->where('subscriptions.status', 'active')
            ->sum('subscription_plans.price');

        $breakdown = Tenant::select('category', DB::raw('count(*) as total'))
            ->groupBy('category')
            ->get();

        return response()->json([
            'stats' => [
                'total_owners' => $totalOwners,
                'suspended_owners' => $suspendedOwners,
                'total_users' => $totalUsers,
                'total_revenue' => $totalRevenue,
            ],
            'breakdown' => $breakdown
        ]);
    }
}
