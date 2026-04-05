<?php

namespace App\Modules\Retail\Services;

use App\Modules\Retail\Repositories\SaleRepository;
use App\Modules\Retail\Repositories\StockMovementRepository;
use App\Modules\Retail\Repositories\CustomerRepository;
use App\Modules\Retail\Models\Sale;
use App\Modules\Retail\Models\Product;
use App\Modules\Retail\Models\SaleReturn;
use App\Modules\Retail\Models\Payment;
use App\Core\Services\TenantService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Exception;

class SaleService
{
    public function __construct(
        protected SaleRepository $saleRepository,
        protected StockMovementRepository $stockMovementRepository,
        protected CustomerRepository $customerRepository,
        protected TenantService $tenantService
    ) {}

    public function processSale(array $data): Sale
    {
        $tenant = $this->tenantService->getTenant();
        $tenantId = $tenant ? $tenant->id : null;

        if (!$tenantId) {
            throw new Exception("Unable to identify current tenant context.");
        }

        return DB::transaction(function () use ($data, $tenantId) {
            // 1. Validate Financial Integrity (Backend Side)
            $items = $data['items'];
            $calculatedSubtotal = 0;
            
            foreach ($items as $item) {
                $product = Product::findOrFail($item['product_id']);
                
                // Check Stock Availability
                if ($product->stock < $item['qty']) {
                    throw new Exception("Insufficient stock for product: {$product->name}. Current: {$product->stock}, Requested: {$item['qty']}");
                }
                
                $calculatedSubtotal += $item['price'] * $item['qty'];
            }

            $discount = (float) ($data['discount'] ?? 0);
            $tax = (float) ($data['tax'] ?? 0);
            $calculatedTotal = $calculatedSubtotal - $discount + $tax;

            // Allow for minor floating point differences if any, but usually we use precise integers/decimals
            if (abs($calculatedTotal - (float)$data['total']) > 0.01) {
                throw new Exception("Financial integrity check failed. Calculated Total: {$calculatedTotal}, Received: {$data['total']}");
            }

            // 2. Prepare Sale Data
            $status = strtoupper($data['status'] ?? 'PENDING');
            
            $saleData = [
                'tenant_id' => $tenantId,
                'invoice_number' => $this->generateInvoiceNumber(),
                'customer_id' => $data['customer_id'] ?? null,
                'user_id' => Auth::id(),
                'subtotal' => $calculatedSubtotal,
                'discount' => $discount,
                'tax' => $tax,
                'total' => $calculatedTotal,
                'payment_method' => $data['payment_method'] ?? 'Cash',
                'amount_paid' => (float) ($data['amount_paid'] ?? $calculatedTotal),
                'change' => (float) ($data['change'] ?? 0),
                'status' => $status,
            ];

            $sale = $this->saleRepository->create($saleData, $items);

            // 3. Log initial payment
            if ($sale->amount_paid > 0) {
                \App\Modules\Retail\Models\Payment::create([
                    'tenant_id' => $tenantId,
                    'paymentable_type' => get_class($sale),
                    'paymentable_id' => $sale->id,
                    'amount' => $sale->amount_paid,
                    'payment_method' => $sale->payment_method,
                    'date' => now(),
                ]);
            }

            // 4. Update Stock & Stats if Completed
            if ($status === 'COMPLETED') {
                if ($sale->customer_id) {
                    $this->customerRepository->incrementStats($sale->customer_id, (float) $sale->total);
                }

                foreach ($items as $item) {
                    // Update Product Stock Directly (already loaded product in step 1 loop but let's be clean)
                    $product = Product::findOrFail($item['product_id']);
                    $product->stock -= $item['qty'];
                    $product->save();

                    $this->stockMovementRepository->create([
                        'tenant_id' => $tenantId,
                        'product_id' => $item['product_id'],
                        'type' => 'out',
                        'quantity' => $item['qty'],
                        'reference_type' => 'Sale',
                        'reference_id' => $sale->id,
                        'description' => 'Sale: ' . $sale->invoice_number,
                    ]);
                }
            }

            return $sale;
        });
    }

    protected function generateInvoiceNumber(): string
    {
        $prefix = 'INV-' . date('Ymd') . '-';
        $lastSale = Sale::withoutGlobalScopes()
            ->where('invoice_number', 'like', $prefix . '%')
            ->orderBy('invoice_number', 'desc')
            ->first();

        if (!$lastSale) {
            return $prefix . '0001';
        }

        $lastNumber = (int) substr($lastSale->invoice_number, -4);
        return $prefix . str_pad($lastNumber + 1, 4, '0', STR_PAD_LEFT);
    }

    public function listSales(int $perPage = 15)
    {
        return $this->saleRepository->paginate($perPage);
    }

    public function getRecentSales(int $limit = 5)
    {
        return $this->saleRepository->getRecent($limit);
    }
    public function recordPayment(string $id, float $amount, string $paymentMethod = 'Cash'): Sale
    {
        $sale = $this->saleRepository->findById($id);
        if (!$sale) {
            throw new Exception("Sale not found.");
        }

        $remaining = $sale->total - $sale->amount_paid;
        if ($amount > $remaining) {
            $amount = $remaining;
        }

        $sale->amount_paid += $amount;
        $sale->save();

        // Log payment
        \App\Modules\Retail\Models\Payment::create([
            'tenant_id' => $sale->tenant_id,
            'paymentable_type' => get_class($sale),
            'paymentable_id' => $sale->id,
            'amount' => $amount,
            'payment_method' => $paymentMethod,
            'date' => now(),
        ]);

        return $sale;
    }

    public function processReturn(array $data): \App\Modules\Retail\Models\SaleReturn
    {
        $sale = Sale::with('items')->findOrFail($data['sale_id']);
        if ($sale->status !== 'COMPLETED') {
            throw new Exception("Only completed sales can be returned.");
        }

        return DB::transaction(function () use ($sale, $data) {
            $tenantId = $sale->tenant_id;
            
            // 1. Create Sale Return record
            $saleReturn = \App\Modules\Retail\Models\SaleReturn::create([
                'tenant_id' => $tenantId,
                'sale_id' => $sale->id,
                'total_refund' => $data['total_refund'],
                'refund_method' => $data['refund_method'] ?? 'Cash',
                'reason' => $data['reason'] ?? null,
                'created_by' => Auth::id(),
            ]);

            $returnedItemsCount = 0;
            $totalSaleItemsCount = $sale->items->sum('quantity');

            foreach ($data['items'] as $item) {
                $saleItem = $sale->items->where('product_id', $item['product_id'])->first();
                if (!$saleItem) continue;

                // 2. Create Return Item record
                \App\Modules\Retail\Models\SaleReturnItem::create([
                    'sale_return_id' => $saleReturn->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['qty'],
                    'price' => $saleItem->price,
                    'subtotal' => $saleItem->price * $item['qty'],
                ]);

                // 3. Update Product Stock (Return to inventory)
                $product = Product::findOrFail($item['product_id']);
                $product->stock += $item['qty'];
                $product->save();

                // 4. Record Stock Movement
                $this->stockMovementRepository->create([
                    'tenant_id' => $tenantId,
                    'product_id' => $item['product_id'],
                    'type' => 'in',
                    'quantity' => $item['qty'],
                    'reference_type' => 'SaleReturn',
                    'reference_id' => $saleReturn->id,
                    'description' => 'Return for Sale: ' . $sale->invoice_number,
                ]);

                $returnedItemsCount += $item['qty'];
            }

            // 5. Update Sale Status
            if ($returnedItemsCount >= $totalSaleItemsCount) {
                $sale->status = 'RETURNED';
            } else {
                $sale->status = 'PARTIAL_RETURN';
            }
            $sale->save();

            // 6. Record Refund Payment (negative payment to balance reports)
            \App\Modules\Retail\Models\Payment::create([
                'tenant_id' => $tenantId,
                'paymentable_type' => get_class($saleReturn),
                'paymentable_id' => $saleReturn->id,
                'amount' => -$data['total_refund'],
                'payment_method' => $data['refund_method'] ?? 'Cash',
                'date' => now(),
            ]);

            return $saleReturn;
        });
    }
}
