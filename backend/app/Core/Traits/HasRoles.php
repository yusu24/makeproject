<?php

namespace App\Core\Traits;

use App\Core\Models\Tenant;
use App\Core\Models\TenantUser;

trait HasRoles
{
    /**
     * Check if user is a global super admin.
     */
    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    /**
     * Get user role in a specific tenant.
     */
    public function getRoleInTenant(string $tenantId): ?string
    {
        if ($this->isSuperAdmin()) {
            return 'super_admin';
        }

        $pivot = TenantUser::where('user_id', $this->id)
            ->where('tenant_id', $tenantId)
            ->first();

        return $pivot ? $pivot->role_in_tenant : null;
    }

    /**
     * Check if user has a specific role (globally or in a tenant).
     */
    public function hasRole(string|array $roles, ?string $tenantId = null): bool
    {
        $roles = (array) $roles;

        if ($this->isSuperAdmin()) {
            return true;
        }

        if ($tenantId) {
            $userRole = $this->getRoleInTenant($tenantId);
            return in_array($userRole, $roles);
        }

        return in_array($this->role, $roles);
    }

    /**
     * Check if user has specific permission in a tenant.
     */
    public function hasPermission(string $permission, ?string $tenantId = null): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        if (!$tenantId) {
            // If no tenantId is provided, we can't check specific permissions 
            // defined in tenant_users pivot unless we have a 'current tenant' context.
            return false;
        }

        $pivot = TenantUser::where('user_id', $this->id)
            ->where('tenant_id', $tenantId)
            ->first();

        if (!$pivot || !is_array($pivot->permissions)) {
            return false;
        }

        return in_array($permission, $pivot->permissions);
    }
}
