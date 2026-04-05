<?php

namespace App\Modules\Jasa\Repositories;

use App\Core\Services\TenantService;
use App\Modules\Jasa\Models\JasaEmployee;

class JasaEmployeeRepository
{
    protected string $tenantId;

    public function __construct(TenantService $tenantService)
    {
        $this->tenantId = $tenantService->getTenantId();
    }

    public function getAll(bool $activeOnly = false): \Illuminate\Database\Eloquent\Collection
    {
        $query = JasaEmployee::query();
        if ($activeOnly) {
            $query->where('is_active', true);
        }
        return $query->orderBy('name')->get();
    }

    public function create(array $data): JasaEmployee
    {
        $data['tenant_id'] = $this->tenantId;
        return JasaEmployee::create($data);
    }

    public function update(string $id, array $data): JasaEmployee
    {
        $record = JasaEmployee::findOrFail($id);
        $record->update($data);
        return $record->fresh();
    }

    public function delete(string $id): void
    {
        JasaEmployee::findOrFail($id)->delete();
    }
}
