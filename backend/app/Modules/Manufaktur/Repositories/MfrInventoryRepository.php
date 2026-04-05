<?php

namespace App\Modules\Manufaktur\Repositories;

use App\Modules\Manufaktur\Models\MfrRawMaterial;
use App\Modules\Manufaktur\Models\MfrFinishedProduct;
use App\Modules\Manufaktur\Models\MfrStockMovement;

class MfrInventoryRepository
{
    public function getRawMaterialStock(): \Illuminate\Database\Eloquent\Collection
    {
        return MfrRawMaterial::with('supplier')
            ->select('id', 'name', 'unit', 'stock_qty', 'reorder_point', 'last_purchase_price', 'supplier_id', 'tenant_id')
            ->get()
            ->map(fn($rm) => array_merge($rm->toArray(), ['is_low_stock' => $rm->isLowStock()]));
    }

    public function getFinishedProductStock(): \Illuminate\Database\Eloquent\Collection
    {
        return MfrFinishedProduct::select('id', 'name', 'sku', 'unit', 'stock_qty', 'hpp', 'selling_price', 'margin_percent', 'tenant_id')
            ->get();
    }

    public function getMovements(array $filters = []): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        return MfrStockMovement::when($filters['item_type'] ?? null, fn($q, $t) => $q->where('item_type', $t))
            ->when($filters['movement_type'] ?? null, fn($q, $t) => $q->where('movement_type', $t))
            ->latest()->paginate(50);
    }

    public function adjust(array $data): MfrStockMovement
    {
        $tenantId = auth()->user()->tenant_id;

        if ($data['item_type'] === 'raw_material') {
            $item = MfrRawMaterial::findOrFail($data['item_id']);
        } else {
            $item = MfrFinishedProduct::findOrFail($data['item_id']);
        }

        $qty      = (float) $data['qty']; // positive = add, negative = reduce
        $newStock = max(0, $item->stock_qty + $qty);
        $item->stock_qty = $newStock;
        $item->save();

        return MfrStockMovement::create([
            'tenant_id'      => $tenantId,
            'item_type'      => $data['item_type'],
            'item_id'        => $data['item_id'],
            'movement_type'  => 'adjustment',
            'qty'            => $qty,
            'unit_cost'      => $data['unit_cost'] ?? 0,
            'stock_after'    => $newStock,
            'notes'          => $data['notes'] ?? 'Penyesuaian stok manual',
        ]);
    }
}
