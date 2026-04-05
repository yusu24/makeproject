<?php

namespace App\Modules\Jasa\Repositories;

use App\Core\Services\TenantService;
use App\Modules\Jasa\Models\JasaService;

class JasaServiceRepository
{
    protected string $tenantId;

    public function __construct(TenantService $tenantService)
    {
        $this->tenantId = $tenantService->getTenantId();
    }

    public function getAll(bool $activeOnly = false): \Illuminate\Database\Eloquent\Collection
    {
        $query = JasaService::with('category');
        if ($activeOnly) {
            $query->where('is_active', true);
        }
        return $query->orderBy('name')->get();
    }

    public function create(array $data): JasaService
    {
        $data['tenant_id'] = $this->tenantId;
        return JasaService::create($data);
    }

    public function update(string $id, array $data): JasaService
    {
        $record = JasaService::findOrFail($id);
        $record->update($data);
        return $record->fresh(['category']);
    }

    public function delete(string $id): void
    {
        JasaService::findOrFail($id)->delete();
    }
}
