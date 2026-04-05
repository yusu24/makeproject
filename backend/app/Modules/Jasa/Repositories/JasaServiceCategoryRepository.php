<?php

namespace App\Modules\Jasa\Repositories;

use App\Core\Services\TenantService;
use App\Modules\Jasa\Models\JasaServiceCategory;

class JasaServiceCategoryRepository
{
    protected string $tenantId;

    public function __construct(TenantService $tenantService)
    {
        $this->tenantId = $tenantService->getTenantId();
    }

    public function getAll(): \Illuminate\Database\Eloquent\Collection
    {
        return JasaServiceCategory::withCount('services')
            ->orderBy('name')
            ->get();
    }

    public function create(array $data): JasaServiceCategory
    {
        $data['tenant_id'] = $this->tenantId;
        $data['slug'] = \Illuminate\Support\Str::slug($data['name']);
        return JasaServiceCategory::create($data);
    }

    public function update(string $id, array $data): JasaServiceCategory
    {
        $record = JasaServiceCategory::findOrFail($id);
        if (isset($data['name'])) {
            $data['slug'] = \Illuminate\Support\Str::slug($data['name']);
        }
        $record->update($data);
        return $record->fresh();
    }

    public function delete(string $id): void
    {
        JasaServiceCategory::findOrFail($id)->delete();
    }
}
