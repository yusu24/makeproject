<?php

namespace App\Core\Scopes;

use App\Core\Models\Tenant;
use App\Core\Services\TenantService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class TenantScope implements Scope
{
    public function apply(Builder $builder, Model $model)
    {
        $tenantService = app(TenantService::class);
        $tenant = $tenantService->getTenant();

        if ($tenant) {
            $builder->where('tenant_id', $tenant->id);
        }
    }
}
