<?php

namespace App\Modules\Budidaya\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Budidaya\Models\BudidayaStaff;
use App\Core\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BudidayaStaffController extends Controller
{
    /**
     * Get the current tenant ID.
     */
    protected function getTenantId(): ?string
    {
        return app(\App\Core\Services\TenantService::class)->getTenantId();
    }

    public function index(): JsonResponse
    {
        $tenantId = $this->getTenantId();
        
        $staff = BudidayaStaff::where('tenant_id', $tenantId)
            ->with('user')
            ->get()
            ->map(function ($bs) {
                return [
                    'id' => $bs->id,
                    'user_id' => $bs->user_id,
                    'name' => $bs->user->name,
                    'email' => $bs->user->email,
                    'role' => $bs->role,
                    'permissions' => $bs->permissions ?? [],
                    'created_at' => $bs->created_at
                ];
            });

        return response()->json(['data' => $staff]);
    }

    public function store(Request $request): JsonResponse
    {
        $tenantId = $this->getTenantId();
        
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'role' => 'required|in:admin,staff',
            'permissions' => 'nullable|array'
        ]);

        return DB::transaction(function () use ($data, $tenantId) {
            $user = User::create([
                'id' => (string) Str::uuid(),
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
            ]);

            $staff = BudidayaStaff::create([
                'id' => (string) Str::uuid(),
                'tenant_id' => $tenantId,
                'user_id' => $user->id,
                'role' => $data['role'],
                'permissions' => $data['permissions'] ?? []
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Budidaya staff created successfully',
                'data' => $staff
            ], 201);
        });
    }

    public function update(Request $request, $id): JsonResponse
    {
        $tenantId = $this->getTenantId();
        $staff = BudidayaStaff::where('id', $id)->where('tenant_id', $tenantId)->first();
        
        if (!$staff) {
            return response()->json(['message' => 'Staff not found'], 404);
        }

        $data = $request->validate([
            'role' => 'nullable|in:admin,staff',
            'permissions' => 'nullable|array',
            'password' => 'nullable|string|min:8',
        ]);

        if (isset($data['password'])) {
            $staff->user->update([
                'password' => Hash::make($data['password'])
            ]);
        }

        $staff->update([
            'role' => $data['role'] ?? $staff->role,
            'permissions' => $data['permissions'] ?? $staff->permissions
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Staff updated successfully',
            'data' => $staff
        ]);
    }

    public function destroy($id): JsonResponse
    {
        $tenantId = $this->getTenantId();
        $staff = BudidayaStaff::where('id', $id)->where('tenant_id', $tenantId)->first();

        if (!$staff) {
            return response()->json(['message' => 'Staff not found'], 404);
        }

        if ($staff->role === 'owner') {
             return response()->json(['message' => 'Cannot delete the owner'], 403);
        }

        $staff->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Staff removed successfully'
        ]);
    }
}
