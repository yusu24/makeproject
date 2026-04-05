<?php

namespace App\Modules\Jasa\Repositories;

use App\Core\Services\TenantService;
use App\Modules\Jasa\Models\JasaCustomer;

class JasaCustomerRepository
{
    protected string $tenantId;

    public function __construct(TenantService $tenantService)
    {
        $this->tenantId = $tenantService->getTenantId();
    }

    public function getAll(string $search = ''): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        return JasaCustomer::when($search, fn($q) => $q->where('name', 'like', "%$search%")
            ->orWhere('phone', 'like', "%$search%")
            ->orWhere('email', 'like', "%$search%"))
            ->orderBy('name')
            ->paginate(20);
    }

    public function create(array $data): JasaCustomer
    {
        $data['tenant_id'] = $this->tenantId;
        return JasaCustomer::create($data);
    }

    public function update(string $id, array $data): JasaCustomer
    {
        $record = JasaCustomer::findOrFail($id);
        $record->update($data);
        return $record->fresh();
    }

    public function delete(string $id): void
    {
        JasaCustomer::findOrFail($id)->delete();
    }
}
