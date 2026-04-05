<?php

namespace App\Modules\Jasa\Repositories;

use App\Core\Services\TenantService;
use App\Modules\Jasa\Models\JasaExpense;

class JasaExpenseRepository
{
    protected string $tenantId;

    public function __construct(TenantService $tenantService)
    {
        $this->tenantId = $tenantService->getTenantId();
    }

    public function getAll(array $filters = []): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        return JasaExpense::when($filters['category'] ?? null, fn($q, $v) => $q->where('category', $v))
            ->when($filters['date_from'] ?? null, fn($q, $v) => $q->where('expense_date', '>=', $v))
            ->when($filters['date_to'] ?? null, fn($q, $v) => $q->where('expense_date', '<=', $v))
            ->orderByDesc('expense_date')
            ->paginate(20);
    }

    public function create(array $data): JasaExpense
    {
        $data['tenant_id'] = $this->tenantId;
        return JasaExpense::create($data);
    }

    public function update(string $id, array $data): JasaExpense
    {
        $record = JasaExpense::findOrFail($id);
        $record->update($data);
        return $record->fresh();
    }

    public function delete(string $id): void
    {
        JasaExpense::findOrFail($id)->delete();
    }
}
