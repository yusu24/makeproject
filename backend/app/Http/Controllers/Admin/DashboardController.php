<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Core\Models\Tenant;
use App\Core\Models\User;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'total_tenants' => Tenant::count(),
            'total_users' => User::count(),
            'active_tenants' => Tenant::where('status', 'active')->count(),
        ];

        return view('admin.dashboard', compact('stats'));
    }
}
