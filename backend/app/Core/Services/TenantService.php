<?php

namespace App\Core\Services;

use App\Core\Models\Tenant;

class TenantService
{
    protected ?Tenant $tenant = null;

    public function setTenant(Tenant $tenant): void
    {
        $this->tenant = $tenant;
    }

    public function getTenant(): ?Tenant
    {
        return $this->tenant;
    }

    public function getTenantId()
    {
        return $this->tenant ? $this->tenant->id : null;
    }

    public function resolveTenant(string $tenantId): ?Tenant
    {
        // Add caching if needed
        return Tenant::find($tenantId);
    }
    
    public function checkActive(): bool
    {
        if (!$this->tenant) return false;
        
        if ($this->tenant->status !== 'active') return false;
        
        if ($this->tenant->expired_at && $this->tenant->expired_at->isPast()) {
            return false;
        }
        
        return true;
    }
}
