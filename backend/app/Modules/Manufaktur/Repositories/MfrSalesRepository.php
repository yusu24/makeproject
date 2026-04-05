<?php

namespace App\Modules\Manufaktur\Repositories;

use App\Modules\Manufaktur\Models\MfrSalesOrder;
use App\Modules\Manufaktur\Models\MfrFinishedProduct;
use App\Modules\Manufaktur\Models\MfrStockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MfrSalesRepository
{
    public function getAll(array $filters = []): \Illuminate\Database\Eloquent\Collection
    {
        return MfrSalesOrder::with('items.finishedProduct')
            ->when($filters['status'] ?? null, fn($q, $s) => $q->where('status', $s))
            ->latest()->get();
    }

    public function create(array $data): MfrSalesOrder
    {
        return DB::transaction(function () use ($data) {
            $tenantId = auth()->user()->tenant_id;
            $data['tenant_id'] = $tenantId;
            $data['so_number'] = $this->generateSoNumber($tenantId);

            $items = $data['items'] ?? [];
            unset($data['items']);

            $total    = 0;
            $totalHpp = 0;

            $so = MfrSalesOrder::create($data);

            foreach ($items as $item) {
                $product = MfrFinishedProduct::findOrFail($item['finished_product_id']);
                $subtotal = $item['qty'] * $item['unit_price'];
                $total    += $subtotal;
                $totalHpp += $item['qty'] * $product->hpp;

                $so->items()->create([
                    'finished_product_id' => $product->id,
                    'qty'                 => $item['qty'],
                    'unit_price'          => $item['unit_price'],
                    'hpp_per_unit'        => $product->hpp,
                    'subtotal'            => $subtotal,
                ]);
            }

            $so->total_amount = $total;
            $so->total_hpp    = $totalHpp;
            $so->save();

            return $so->fresh('items.finishedProduct');
        });
    }

    public function update(string $id, array $data): MfrSalesOrder
    {
        $so = MfrSalesOrder::findOrFail($id);
        $so->update($data);
        return $so->fresh('items.finishedProduct');
    }

    /**
     * Confirm shipment: deduct finished product stock.
     */
    public function ship(string $id): MfrSalesOrder
    {
        return DB::transaction(function () use ($id) {
            $so = MfrSalesOrder::with('items.finishedProduct')->findOrFail($id);

            if (!in_array($so->status, ['draft', 'confirmed'])) {
                throw ValidationException::withMessages(['status' => 'Status sales order tidak valid untuk pengiriman.']);
            }

            // Validate stock
            foreach ($so->items as $item) {
                $product = $item->finishedProduct;
                if ($product->stock_qty < $item->qty) {
                    throw ValidationException::withMessages([
                        'stock' => "Stok produk '{$product->name}' tidak mencukupi. Stok: {$product->stock_qty}, dibutuhkan: {$item->qty}."
                    ]);
                }
            }

            foreach ($so->items as $item) {
                $product  = $item->finishedProduct;
                $newStock = $product->stock_qty - $item->qty;
                $product->stock_qty = $newStock;
                $product->save();

                MfrStockMovement::create([
                    'tenant_id'      => $so->tenant_id,
                    'item_type'      => 'finished_product',
                    'item_id'        => $product->id,
                    'movement_type'  => 'sale_out',
                    'reference_type' => 'MfrSalesOrder',
                    'reference_id'   => $so->id,
                    'qty'            => -$item->qty,
                    'unit_cost'      => $item->hpp_per_unit,
                    'stock_after'    => $newStock,
                    'notes'          => "Penjualan SO #{$so->so_number}",
                ]);
            }

            $so->status        = 'shipped';
            $so->delivery_date = now()->toDateString();
            $so->save();

            return $so->fresh('items.finishedProduct');
        });
    }

    public function delete(string $id): void
    {
        MfrSalesOrder::findOrFail($id)->delete();
    }

    private function generateSoNumber(string $tenantId): string
    {
        $prefix = 'SO-' . now()->format('Ymd') . '-';
        $count  = MfrSalesOrder::withoutGlobalScopes()->where('tenant_id', $tenantId)
            ->whereDate('created_at', today())->count();
        return $prefix . str_pad($count + 1, 4, '0', STR_PAD_LEFT);
    }
}
