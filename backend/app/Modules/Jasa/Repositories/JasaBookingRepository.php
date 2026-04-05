<?php

namespace App\Modules\Jasa\Repositories;

use App\Core\Services\TenantService;
use App\Modules\Jasa\Models\JasaBooking;
use App\Modules\Jasa\Models\JasaBookingItem;

class JasaBookingRepository
{
    protected string $tenantId;

    public function __construct(TenantService $tenantService)
    {
        $this->tenantId = $tenantService->getTenantId();
    }

    public function getAll(array $filters = []): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        return JasaBooking::with(['customer', 'employee', 'items'])
            ->when($filters['status'] ?? null, fn($q, $v) => $q->where('status', $v))
            ->when($filters['date'] ?? null, fn($q, $v) => $q->whereDate('scheduled_at', $v))
            ->orderByDesc('scheduled_at')
            ->paginate(20);
    }

    public function getToday(): \Illuminate\Database\Eloquent\Collection
    {
        return JasaBooking::with(['customer', 'employee', 'items'])
            ->whereDate('scheduled_at', today())
            ->orderBy('scheduled_at')
            ->get();
    }

    public function create(array $data): JasaBooking
    {
        $data['tenant_id'] = $this->tenantId;
        $data['booking_number'] = $this->generateBookingNumber();

        $items = $data['items'] ?? [];
        unset($data['items']);

        $booking = JasaBooking::create($data);

        foreach ($items as $item) {
            JasaBookingItem::create([
                'booking_id' => $booking->id,
                'service_id' => $item['service_id'],
                'service_name' => $item['service_name'],
                'price' => $item['price'],
                'quantity' => $item['quantity'] ?? 1,
                'subtotal' => $item['price'] * ($item['quantity'] ?? 1),
            ]);
        }

        return $booking->load(['customer', 'employee', 'items']);
    }

    public function update(string $id, array $data): JasaBooking
    {
        $booking = JasaBooking::findOrFail($id);
        $booking->update($data);
        return $booking->fresh(['customer', 'employee', 'items']);
    }

    public function delete(string $id): void
    {
        JasaBooking::findOrFail($id)->delete();
    }

    private function generateBookingNumber(): string
    {
        $prefix = 'BK';
        $date = now()->format('ymd');
        $last = JasaBooking::withoutGlobalScopes()
            ->where('tenant_id', $this->tenantId)
            ->whereDate('created_at', today())
            ->count();
        return $prefix . $date . str_pad($last + 1, 4, '0', STR_PAD_LEFT);
    }
}
