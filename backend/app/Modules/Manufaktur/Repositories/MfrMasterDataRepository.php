<?php

namespace App\Modules\Manufaktur\Repositories;

use App\Modules\Manufaktur\Models\MfrSupplier;
use App\Modules\Manufaktur\Models\MfrRawMaterial;
use App\Modules\Manufaktur\Models\MfrFinishedProduct;
use App\Modules\Manufaktur\Models\MfrBillOfMaterial;
use App\Modules\Manufaktur\Models\MfrBomItem;
use Illuminate\Support\Facades\DB;

class MfrMasterDataRepository
{
    // ── Suppliers ──────────────────────────────────────────────────────────
    public function getSuppliers(array $filters = []): \Illuminate\Database\Eloquent\Collection
    {
        return MfrSupplier::when($filters['search'] ?? null, fn($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->latest()->get();
    }

    public function createSupplier(array $data): MfrSupplier
    {
        $data['tenant_id'] = auth()->user()->tenant_id;
        return MfrSupplier::create($data);
    }

    public function updateSupplier(string $id, array $data): MfrSupplier
    {
        $supplier = MfrSupplier::findOrFail($id);
        $supplier->update($data);
        return $supplier->fresh();
    }

    public function deleteSupplier(string $id): void
    {
        MfrSupplier::findOrFail($id)->delete();
    }

    // ── Raw Materials ─────────────────────────────────────────────────────
    public function getRawMaterials(array $filters = []): \Illuminate\Database\Eloquent\Collection
    {
        return MfrRawMaterial::with('supplier')
            ->when($filters['search'] ?? null, fn($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->when($filters['low_stock'] ?? false, fn($q) => $q->whereColumn('stock_qty', '<=', 'reorder_point'))
            ->latest()->get();
    }

    public function createRawMaterial(array $data): MfrRawMaterial
    {
        $data['tenant_id'] = auth()->user()->tenant_id;
        return MfrRawMaterial::create($data);
    }

    public function updateRawMaterial(string $id, array $data): MfrRawMaterial
    {
        $rm = MfrRawMaterial::findOrFail($id);
        $rm->update($data);
        return $rm->fresh(['supplier']);
    }

    public function deleteRawMaterial(string $id): void
    {
        MfrRawMaterial::findOrFail($id)->delete();
    }

    // ── Finished Products ─────────────────────────────────────────────────
    public function getFinishedProducts(array $filters = []): \Illuminate\Database\Eloquent\Collection
    {
        return MfrFinishedProduct::with('bom.items.rawMaterial')
            ->when($filters['search'] ?? null, fn($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->latest()->get();
    }

    public function createFinishedProduct(array $data): MfrFinishedProduct
    {
        $data['tenant_id'] = auth()->user()->tenant_id;
        $product = MfrFinishedProduct::create($data);
        return $product;
    }

    public function updateFinishedProduct(string $id, array $data): MfrFinishedProduct
    {
        $product = MfrFinishedProduct::findOrFail($id);
        $product->update($data);
        if (isset($data['selling_price']) || isset($data['hpp'])) {
            $product->recalculateMargin();
            $product->save();
        }
        return $product->fresh();
    }

    public function deleteFinishedProduct(string $id): void
    {
        MfrFinishedProduct::findOrFail($id)->delete();
    }

    // ── BOM ───────────────────────────────────────────────────────────────
    public function getBom(string $productId): ?MfrBillOfMaterial
    {
        return MfrBillOfMaterial::with('items.rawMaterial')
            ->where('finished_product_id', $productId)->first();
    }

    public function saveBom(string $productId, array $data): MfrBillOfMaterial
    {
        return DB::transaction(function () use ($productId, $data) {
            $tenantId = auth()->user()->tenant_id;
            $bom = MfrBillOfMaterial::updateOrCreate(
                ['finished_product_id' => $productId, 'tenant_id' => $tenantId],
                ['waste_percent' => $data['waste_percent'] ?? 0, 'notes' => $data['notes'] ?? null]
            );

            // Sync items
            $bom->items()->delete();
            foreach ($data['items'] as $item) {
                $rm = MfrRawMaterial::findOrFail($item['raw_material_id']);
                $bom->items()->create([
                    'raw_material_id' => $rm->id,
                    'qty_per_unit'    => $item['qty_per_unit'],
                    'unit_cost'       => $rm->last_purchase_price,
                ]);
            }

            $bom->load('items');
            $bom->recalculateCost();

            // Update HPP on the product
            $product = MfrFinishedProduct::findOrFail($productId);
            $product->hpp = $bom->estimated_cost;
            $product->recalculateMargin();
            $product->save();

            return $bom->fresh('items.rawMaterial');
        });
    }
}
