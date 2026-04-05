<?php

namespace App\Modules\Jasa\Repositories;

use App\Core\Services\TenantService;
use App\Modules\Jasa\Models\JasaCommission;
use App\Modules\Jasa\Models\JasaCustomer;
use App\Modules\Jasa\Models\JasaTransaction;
use App\Modules\Jasa\Models\JasaTransactionItem;
use Illuminate\Support\Facades\DB;

class JasaTransactionRepository
{
    protected string $tenantId;

    public function __construct(TenantService $tenantService)
    {
        $this->tenantId = $tenantService->getTenantId();
    }

    public function getAll(array $filters = []): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        return JasaTransaction::with(['customer', 'items'])
            ->when($filters['payment_status'] ?? null, fn($q, $v) => $q->where('payment_status', $v))
            ->when($filters['status'] ?? null, fn($q, $v) => $q->where('status', $v))
            ->when($filters['date_from'] ?? null, fn($q, $v) => $q->where('transaction_date', '>=', $v))
            ->when($filters['date_to'] ?? null, fn($q, $v) => $q->where('transaction_date', '<=', $v))
            ->orderByDesc('transaction_date')
            ->paginate(20);
    }

    public function create(array $data): JasaTransaction
    {
        return DB::transaction(function () use ($data) {
            $data['tenant_id'] = $this->tenantId;
            $data['invoice_number'] = $this->generateInvoiceNumber();

            $items = $data['items'] ?? [];
            unset($data['items']);

            // Calculate totals
            $subtotal = collect($items)->sum(fn($i) => $i['price'] * ($i['quantity'] ?? 1) - ($i['discount'] ?? 0));
            $data['subtotal'] = $subtotal;
            $data['total_amount'] = $subtotal - ($data['discount_amount'] ?? 0) + ($data['tax_amount'] ?? 0);

            $transaction = JasaTransaction::create($data);

            foreach ($items as $item) {
                $itemSubtotal = $item['price'] * ($item['quantity'] ?? 1) - ($item['discount'] ?? 0);
                JasaTransactionItem::create([
                    'transaction_id' => $transaction->id,
                    'service_id' => $item['service_id'] ?? null,
                    'description' => $item['description'],
                    'price' => $item['price'],
                    'quantity' => $item['quantity'] ?? 1,
                    'discount' => $item['discount'] ?? 0,
                    'subtotal' => $itemSubtotal,
                ]);
            }

            // Update customer metrics
            JasaCustomer::where('id', $data['customer_id'])->increment('total_transactions');
            JasaCustomer::where('id', $data['customer_id'])->increment('total_spent', $data['total_amount']);
            JasaCustomer::where('id', $data['customer_id'])->update(['last_transaction_at' => now()]);

            // Auto-create commission if employee is assigned via booking
            if ($transaction->booking && $transaction->booking->employee_id) {
                $employee = $transaction->booking->employee;
                if ($employee && $employee->commission_percent > 0) {
                    JasaCommission::create([
                        'tenant_id' => $this->tenantId,
                        'employee_id' => $employee->id,
                        'transaction_id' => $transaction->id,
                        'transaction_amount' => $transaction->total_amount,
                        'commission_percent' => $employee->commission_percent,
                        'commission_amount' => $transaction->total_amount * $employee->commission_percent / 100,
                        'status' => 'pending',
                        'period_month' => now()->startOfMonth()->toDateString(),
                    ]);
                }
            }

            return $transaction->load(['customer', 'items']);
        });
    }

    public function updatePayment(string $id, array $data): JasaTransaction
    {
        $transaction = JasaTransaction::findOrFail($id);
        $transaction->update($data);

        // Auto-update payment status
        if ($transaction->paid_amount >= $transaction->total_amount) {
            $transaction->update(['payment_status' => 'paid']);
        } elseif ($transaction->paid_amount > 0) {
            $transaction->update(['payment_status' => 'partial']);
        }

        return $transaction->fresh(['customer', 'items']);
    }

    public function delete(string $id): void
    {
        JasaTransaction::findOrFail($id)->delete();
    }

    private function generateInvoiceNumber(): string
    {
        $prefix = 'INV';
        $date = now()->format('Ymd');
        $last = JasaTransaction::withoutGlobalScopes()
            ->where('tenant_id', $this->tenantId)
            ->whereDate('created_at', today())
            ->count();
        return $prefix . '-' . $date . '-' . str_pad($last + 1, 4, '0', STR_PAD_LEFT);
    }
}
