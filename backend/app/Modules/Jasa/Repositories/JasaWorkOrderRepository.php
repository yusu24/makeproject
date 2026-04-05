<?php

namespace App\Modules\Jasa\Repositories;

use App\Core\Services\TenantService;
use App\Modules\Jasa\Models\JasaWorkOrder;

class JasaWorkOrderRepository
{
    protected string $tenantId;

    public function __construct(TenantService $tenantService)
    {
        $this->tenantId = $tenantService->getTenantId();
    }

    public function getAll(array $filters = []): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        return JasaWorkOrder::with(['customer', 'employee', 'transaction'])
            ->when($filters['status'] ?? null, fn($q, $v) => $q->where('status', $v))
            ->orderByDesc('created_at')
            ->paginate(20);
    }

    public function create(array $data): JasaWorkOrder
    {
        $data['tenant_id'] = $this->tenantId;
        $data['wo_number'] = $this->generateWoNumber();
        return JasaWorkOrder::create($data)->load(['customer', 'employee']);
    }

    public function update(string $id, array $data): JasaWorkOrder
    {
        $wo = JasaWorkOrder::findOrFail($id);

        if (isset($data['status']) && $data['status'] === 'completed' && !$wo->completed_at) {
            $data['completed_at'] = now();
            $data['progress_percent'] = 100;
        }

        $wo->update($data);
        return $wo->fresh(['customer', 'employee', 'transaction']);
    }

    public function delete(string $id): void
    {
        JasaWorkOrder::findOrFail($id)->delete();
    }

    private function generateWoNumber(): string
    {
        $prefix = 'WO';
        $date = now()->format('ymd');
        $last = JasaWorkOrder::withoutGlobalScopes()
            ->where('tenant_id', $this->tenantId)
            ->whereDate('created_at', today())
            ->count();
        return $prefix . $date . str_pad($last + 1, 4, '0', STR_PAD_LEFT);
    }
}
