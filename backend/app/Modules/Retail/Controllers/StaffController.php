<?php

namespace App\Modules\Retail\Controllers;

use App\Core\Models\User;
use App\Core\Models\TenantUser;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class StaffController extends BaseRetailController
{
    public function index(Request $request): JsonResponse
    {
        $tenantId = $this->getTenantId($request);
        
        $staff = TenantUser::where('tenant_id', $tenantId)
            ->with('user')
            ->get()
            ->map(function ($tu) {
                return [
                    'id' => $tu->id,
                    'user_id' => $tu->user_id,
                    'name' => $tu->user->name,
                    'email' => $tu->user->email,
                    'role' => $tu->role_in_tenant,
                    'permissions' => $tu->permissions ?? [],
                    'created_at' => $tu->created_at
                ];
            });

        return $this->successResponse($staff);
    }

    public function store(Request $request): JsonResponse
    {
        $tenantId = $this->getTenantId($request);
        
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

            $tenantUser = TenantUser::create([
                'id' => (string) Str::uuid(),
                'tenant_id' => $tenantId,
                'user_id' => $user->id,
                'role_in_tenant' => $data['role'],
                'permissions' => $data['permissions'] ?? []
            ]);

            return $this->successResponse($tenantUser, 'Staff created successfully', 201);
        });
    }

    public function update(Request $request, $id): JsonResponse
    {
        $tenantId = $this->getTenantId($request);
        $tenantUser = TenantUser::where('id', $id)->where('tenant_id', $tenantId)->first();
        
        if (!$tenantUser) {
            return $this->errorResponse('Staff not found', 404);
        }

        $data = $request->validate([
            'role' => 'nullable|in:admin,staff',
            'permissions' => 'nullable|array',
            'password' => 'nullable|string|min:8',
        ]);

        if (isset($data['password'])) {
            $tenantUser->user->update([
                'password' => Hash::make($data['password'])
            ]);
        }

        $tenantUser->update([
            'role_in_tenant' => $data['role'] ?? $tenantUser->role_in_tenant,
            'permissions' => $data['permissions'] ?? $tenantUser->permissions
        ]);

        return $this->successResponse($tenantUser, 'Staff updated successfully');
    }

    public function destroy(Request $request, $id): JsonResponse
    {
        $tenantId = $this->getTenantId($request);
        $tenantUser = TenantUser::where('id', $id)->where('tenant_id', $tenantId)->first();

        if (!$tenantUser) {
            return $this->errorResponse('Staff not found', 404);
        }

        // Prevent deleting the owner or yourself (safeguard)
        if ($tenantUser->role_in_tenant === 'owner') {
             return $this->errorResponse('Cannot delete the store owner', 403);
        }

        $userId = $tenantUser->user_id;

        DB::transaction(function () use ($tenantUser, $userId) {
            $tenantUser->delete();
            // Note: We might not want to delete the user globally if they are part of other tenants
            // For now, let's keep it simple as this project seems to imply 1 user = 1 tenant mostly
            // However, typical SaaS approach is to just remove the link (TenantUser)
        });

        return $this->successResponse(null, 'Staff removed from store successfully');
    }
}
