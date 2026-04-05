<?php

namespace App\Modules\Retail\Services;

use App\Modules\Retail\Repositories\PurchaseRepository;
use App\Modules\Retail\Repositories\ProductRepository;
use App\Modules\Retail\Repositories\StockMovementRepository;
use App\Core\Services\TenantService;
use Exception;
use Illuminate\Support\Facades\DB;

class PurchaseService
{
    public function __construct(
        protected PurchaseRepository $purchaseRepository,
        protected ProductRepository $productRepository,
        protected StockMovementRepository $stockMovementRepository,
        protected TenantService $tenantService
    ) {}

    public function listPurchases(int $perPage = 15)
    {
        return $this->purchaseRepository->getAll($perPage);
    }

    public function getPurchase(string $id)
    {
        return $this->purchaseRepository->findById($id);
    }

    public function processPurchase(array $data)
    {
        $tenant = $this->tenantService->getTenant();
        $tenantId = $tenant ? $tenant->id : null;

        if (!$tenantId) {
            throw new Exception("Unable to identify current tenant context.");
        }

        return DB::transaction(function () use ($data, $tenantId) {
            $purchaseData = [
                'tenant_id' => $tenantId,
                'supplier_id' => $data['supplier_id'],
                'invoice_number' => $data['invoice_number'],
                'total' => $data['total'],
                'status' => $data['status'] ?? 'Received',
                'notes' => $data['notes'] ?? null,
                'payment_method' => $data['payment_method'] ?? 'Cash',
                'amount_paid' => (float)($data['amount_paid'] ?? 0),
            ];

            $purchase = $this->purchaseRepository->create($purchaseData, $data['items']);

            // Log initial payment
            if ($purchase->amount_paid > 0) {
                \App\Modules\Retail\Models\Payment::create([
                    'tenant_id' => $tenantId,
                    'paymentable_type' => get_class($purchase),
                    'paymentable_id' => $purchase->id,
                    'amount' => $purchase->amount_paid,
                    'payment_method' => $purchase->payment_method ?? 'Cash',
                    'date' => now(),
                ]);
            }

            // If status is Received, record stock movements
            if ($purchase->status === 'Received') {
                foreach ($data['items'] as $item) {
                    $this->stockMovementRepository->create([
                        'tenant_id' => $tenantId,
                        'product_id' => $item['product_id'],
                        'type' => 'in',
                        'quantity' => (int)$item['quantity'],
                        'reference_type' => 'purchase',
                        'reference_id' => $purchase->id,
                        'description' => "Purchase Order: {$purchase->invoice_number}"
                    ]);
                }
            }

            return $purchase;
        });
    }

    public function receivePurchase(string $id, array $data)
    {
        $tenant = $this->tenantService->getTenant();
        $tenantId = $tenant ? $tenant->id : null;

        return DB::transaction(function () use ($id, $data, $tenantId) {
            $purchase = $this->purchaseRepository->findById($id);
            
            if (!$purchase) {
                throw new Exception("Purchase Order not found.");
            }

            if (strtolower($purchase->status ?? '') === 'received') {
                throw new Exception("This purchase has already been received.");
            }

            $isPartial = $data['is_partial'] ?? false;
            
            // Update purchase status
            $updateData = [
                'notes' => $data['notes'] ?? $purchase->notes
            ];
            
            // Only mark as Received if this is NOT a partial receive
            if (!$isPartial) {
                $updateData['status'] = 'Received';
                $updateData['received_at'] = now();
            }
            
            $purchase->update($updateData);

            // Record stock movements with custom quantities
            if (isset($data['items']) && is_array($data['items'])) {
                foreach ($data['items'] as $item) {
                    if ($item['quantity'] > 0) {
                        $this->stockMovementRepository->create([
                            'tenant_id' => $tenantId,
                            'product_id' => $item['product_id'],
                            'type' => 'in',
                            'quantity' => (int)$item['quantity'],
                            'reference_type' => 'purchase',
                            'reference_id' => $purchase->id,
                            'description' => ($isPartial ? "Partial Receive: " : "Received Purchase: ") . "{$purchase->invoice_number}"
                        ]);
                    }
                }
            } else {
                // Fallback: use original quantities if no custom quantities provided
                foreach ($purchase->items as $item) {
                    $this->stockMovementRepository->create([
                        'tenant_id' => $tenantId,
                        'product_id' => $item->product_id,
                        'type' => 'in',
                        'quantity' => (int)$item->quantity,
                        'reference_type' => 'purchase',
                        'reference_id' => $purchase->id,
                        'description' => "Received Purchase: {$purchase->invoice_number}"
                    ]);
                }
            }

            return $purchase->fresh();
        });
    }

    public function recordPayment(string $id, float $amount, string $paymentMethod = 'Cash')
    {
        $purchase = $this->purchaseRepository->findById($id);
        if (!$purchase) {
            throw new Exception("Purchase Order not found.");
        }

        $remaining = $purchase->total - $purchase->amount_paid;
        if ($amount > $remaining) {
            $amount = $remaining;
        }

        $purchase->amount_paid += $amount;
        $purchase->save();

        // Log payment
        \App\Modules\Retail\Models\Payment::create([
            'tenant_id' => $purchase->tenant_id,
            'paymentable_type' => get_class($purchase),
            'paymentable_id' => $purchase->id,
            'amount' => $amount,
            'payment_method' => $paymentMethod,
            'date' => now(),
        ]);

        return $purchase;
    }
}
