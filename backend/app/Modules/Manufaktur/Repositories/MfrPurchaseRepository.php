<?php

namespace App\Modules\Manufaktur\Repositories;

use App\Modules\Manufaktur\Models\MfrPurchaseOrder;
use App\Modules\Manufaktur\Models\MfrPurchaseOrderItem;
use App\Modules\Manufaktur\Models\MfrRawMaterial;
use App\Modules\Manufaktur\Models\MfrStockMovement;
use Illuminate\Support\Facades\DB;

class MfrPurchaseRepository
{
    public function getAll(array $filters = []): \Illuminate\Database\Eloquent\Collection
    {
        return MfrPurchaseOrder::with(['supplier', 'items.rawMaterial'])
            ->when($filters['status'] ?? null, fn($q, $s) => $q->where('status', $s))
            ->latest()->get();
    }

    public function create(array $data): MfrPurchaseOrder
    {
        return DB::transaction(function () use ($data) {
            $tenantId = auth()->user()->tenant_id;
            $data['tenant_id'] = $tenantId;
            $data['po_number'] = $this->generatePoNumber($tenantId);

            $items = $data['items'] ?? [];
            unset($data['items']);

            $total = collect($items)->sum(fn($i) => $i['qty_ordered'] * $i['unit_price']);
            $data['total_amount'] = $total;

            $po = MfrPurchaseOrder::create($data);

            foreach ($items as $item) {
                $po->items()->create([
                    'raw_material_id' => $item['raw_material_id'],
                    'qty_ordered'     => $item['qty_ordered'],
                    'qty_received'    => 0,
                    'unit_price'      => $item['unit_price'],
                    'subtotal'        => $item['qty_ordered'] * $item['unit_price'],
                ]);
            }

            return $po->fresh(['supplier', 'items.rawMaterial']);
        });
    }

    public function update(string $id, array $data): MfrPurchaseOrder
    {
        $po = MfrPurchaseOrder::findOrFail($id);
        $po->update($data);
        return $po->fresh(['supplier', 'items.rawMaterial']);
    }

    /**
     * Receive goods: update raw material stock and record movements.
     */
    public function receive(string $id): MfrPurchaseOrder
    {
        return DB::transaction(function () use ($id) {
            $po = MfrPurchaseOrder::with(['items.rawMaterial'])->findOrFail($id);

            foreach ($po->items as $item) {
                $rm = $item->rawMaterial;
                $newStock = $rm->stock_qty + $item->qty_ordered;
                $rm->stock_qty = $newStock;
                $rm->last_purchase_price = $item->unit_price;
                $rm->save();

                $item->qty_received = $item->qty_ordered;
                $item->save();

                MfrStockMovement::create([
                    'tenant_id'      => $po->tenant_id,
                    'item_type'      => 'raw_material',
                    'item_id'        => $rm->id,
                    'movement_type'  => 'purchase_in',
                    'reference_type' => 'MfrPurchaseOrder',
                    'reference_id'   => $po->id,
                    'qty'            => $item->qty_ordered,
                    'unit_cost'      => $item->unit_price,
                    'stock_after'    => $newStock,
                    'notes'          => "Penerimaan PO #{$po->po_number}",
                ]);
            }

            $po->status        = 'received';
            $po->received_date = now()->toDateString();
            $po->save();

            return $po->fresh(['supplier', 'items.rawMaterial']);
        });
    }

    public function delete(string $id): void
    {
        MfrPurchaseOrder::findOrFail($id)->delete();
    }

    private function generatePoNumber(string $tenantId): string
    {
        $prefix = 'PO-' . now()->format('Ymd') . '-';
        $count  = MfrPurchaseOrder::withoutGlobalScopes()->where('tenant_id', $tenantId)
            ->whereDate('created_at', today())->count();
        return $prefix . str_pad($count + 1, 4, '0', STR_PAD_LEFT);
    }
}
