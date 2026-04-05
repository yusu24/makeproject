<?php

namespace App\Modules\Admin\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Tenant\Models\Tenant;
use App\Modules\Account\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class TenantController extends Controller
{
    public function index(Request $request)
    {
        $query = Tenant::with(['plan', 'owner']);

        if ($request->has('category') && $request->category !== 'All') {
            $query->where('category', $request->category);
        }

        if ($request->has('status') && $request->status !== 'All') {
            $query->where('status', $request->status);
        }

        if ($request->has('search')) {
            $query->where('business_name', 'like', '%' . $request->search . '%');
        }

        return response()->json($query->paginate(10));
    }

    public function show($id)
    {
        $tenant = Tenant::with(['plan', 'owner', 'users'])->findOrFail($id);
        return response()->json($tenant);
    }

    public function updateStatus(Request $request, $id)
    {
        $tenant = Tenant::findOrFail($id);
        $tenant->status = $request->status;
        $tenant->save();

        return response()->json(['message' => 'Tenant status updated successfully', 'tenant' => $tenant]);
    }

    public function resetPassword(Request $request, $id)
    {
        $tenant = Tenant::findOrFail($id);
        $owner = User::where('tenant_id', $tenant->id)->where('role', 'owner')->firstOrFail();
        
        $owner->password = Hash::make($request->password);
        $owner->save();

        return response()->json(['message' => 'Owner password reset successfully']);
    }

    public function destroy($id)
    {
        $tenant = Tenant::findOrFail($id);
        $tenant->delete();

        return response()->json(['message' => 'Tenant and associated data deleted successfully']);
    }
}
