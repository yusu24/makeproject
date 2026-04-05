<?php

namespace App\Modules\Manufaktur\Repositories;

use App\Modules\Manufaktur\Models\MfrWorkOrder;
use App\Modules\Manufaktur\Models\MfrWorkOrderMaterial;
use App\Modules\Manufaktur\Models\MfrRawMaterial;
use App\Modules\Manufaktur\Models\MfrFinishedProduct;
use App\Modules\Manufaktur\Models\MfrStockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MfrWorkOrderRepository
{
    public function getAll(array $filters = []): \Illuminate\Database\Eloquent\Collection
    {
        return MfrWorkOrder::with(['finishedProduct', 'materials.rawMaterial'])
            ->when($filters['status'] ?? null, fn($q, $s) => $q->where('status', $s))
            ->latest()->get();
    }

    public function create(array $data): MfrWorkOrder
    {
        return DB::transaction(function () use ($data) {
            $tenantId = auth()->user()->tenant_id;
            $data['tenant_id'] = $tenantId;
            $data['wo_number'] = $this->generateWoNumber($tenantId);

            // Pre-fill HPP from BOM
            $product = MfrFinishedProduct::with('bom.items.rawMaterial')->findOrFail($data['finished_product_id']);
            $data['hpp_estimated'] = ($product->hpp ?? 0) * $data['target_qty'];

            $wo = MfrWorkOrder::create($data);

            // Pre-populate materials from BOM
            if ($product->bom) {
                foreach ($product->bom->items as $item) {
                    $wo->materials()->create([
                        'raw_material_id' => $item->raw_material_id,
                        'qty_planned'     => $item->qty_per_unit * $data['target_qty'],
                        'qty_actual'      => 0,
                        'unit_cost'       => $item->unit_cost,
                    ]);
                }
            }

            return $wo->fresh(['finishedProduct', 'materials.rawMaterial']);
        });
    }

    public function update(string $id, array $data): MfrWorkOrder
    {
        $wo = MfrWorkOrder::findOrFail($id);
        if (in_array($wo->status, ['completed', 'canceled'])) {
            throw ValidationException::withMessages(['status' => 'Work order sudah selesai atau dibatalkan.']);
        }
        $wo->update($data);
        return $wo->fresh(['finishedProduct', 'materials.rawMaterial']);
    }

    /**
     * Start production: validate stock, deduct raw materials, set status in_progress.
     */
    public function process(string $id): MfrWorkOrder
    {
        return DB::transaction(function () use ($id) {
            $wo = MfrWorkOrder::with(['materials.rawMaterial', 'finishedProduct'])->findOrFail($id);

            if ($wo->status !== 'draft') {
                throw ValidationException::withMessages(['status' => 'Hanya WO berstatus draft yang bisa diproses.']);
            }

            // Validate sufficient stock
            foreach ($wo->materials as $mat) {
                $rm = $mat->rawMaterial;
                if (($rm->stock_qty ?? 0) < $mat->qty_planned) {
                    throw ValidationException::withMessages([
                        'stock' => "Stok bahan baku '{$rm->name}' tidak mencukupi. Stok saat ini: {$rm->stock_qty} {$rm->unit}, dibutuhkan: {$mat->qty_planned} {$rm->unit}."
                    ]);
                }
            }

            // Deduct stock and record movements
            foreach ($wo->materials as $mat) {
                $rm = $mat->rawMaterial;
                $newStock = $rm->stock_qty - $mat->qty_planned;
                $rm->stock_qty = $newStock;
                $rm->save();

                $mat->qty_actual = $mat->qty_planned;
                $mat->save();

                MfrStockMovement::create([
                    'tenant_id'      => $wo->tenant_id,
                    'item_type'      => 'raw_material',
                    'item_id'        => $rm->id,
                    'movement_type'  => 'wo_consume',
                    'reference_type' => 'MfrWorkOrder',
                    'reference_id'   => $wo->id,
                    'qty'            => -$mat->qty_planned,
                    'unit_cost'      => $mat->unit_cost,
                    'stock_after'    => $newStock,
                    'notes'          => "Konsumsi WO #{$wo->wo_number}",
                ]);
            }

            $wo->status     = 'in_progress';
            $wo->start_date = now()->toDateString();
            $wo->save();

            return $wo->fresh(['finishedProduct', 'materials.rawMaterial']);
        });
    }

    /**
     * Complete production: add finished product to stock, calculate actual HPP.
     */
    public function complete(string $id, array $data): MfrWorkOrder
    {
        return DB::transaction(function () use ($id, $data) {
            $wo = MfrWorkOrder::with(['materials', 'finishedProduct'])->findOrFail($id);

            if ($wo->status !== 'in_progress') {
                throw ValidationException::withMessages(['status' => 'Hanya WO dalam proses yang bisa diselesaikan.']);
            }

            $producedQty = $data['produced_qty'] ?? $wo->target_qty;

            // Actual HPP: total material cost + labor + overhead, per unit × producedQty
            $materialCost = $wo->materials->sum(fn($m) => $m->qty_actual * $m->unit_cost);
            $totalCost    = $materialCost + $wo->labor_cost + $wo->overhead_cost;
            $hppPerUnit   = $producedQty > 0 ? $totalCost / $producedQty : 0;

            // Update finished product HPP & stock
            $product = $wo->finishedProduct;
            $newStock = $product->stock_qty + $producedQty;
            $product->hpp        = $hppPerUnit;
            $product->stock_qty  = $newStock;
            $product->recalculateMargin();
            $product->save();

            MfrStockMovement::create([
                'tenant_id'      => $wo->tenant_id,
                'item_type'      => 'finished_product',
                'item_id'        => $product->id,
                'movement_type'  => 'wo_produce',
                'reference_type' => 'MfrWorkOrder',
                'reference_id'   => $wo->id,
                'qty'            => $producedQty,
                'unit_cost'      => $hppPerUnit,
                'stock_after'    => $newStock,
                'notes'          => "Hasil produksi WO #{$wo->wo_number}",
            ]);

            $wo->produced_qty    = $producedQty;
            $wo->hpp_actual      = $totalCost;
            $wo->status          = 'completed';
            $wo->completed_date  = now()->toDateString();
            $wo->save();

            return $wo->fresh(['finishedProduct', 'materials.rawMaterial']);
        });
    }

    public function cancel(string $id): MfrWorkOrder
    {
        $wo = MfrWorkOrder::findOrFail($id);
        if ($wo->status === 'completed') {
            throw ValidationException::withMessages(['status' => 'Work order yang sudah selesai tidak bisa dibatalkan.']);
        }
        $wo->status = 'canceled';
        $wo->save();
        return $wo;
    }

    public function delete(string $id): void
    {
        $wo = MfrWorkOrder::findOrFail($id);
        if ($wo->status !== 'draft') {
            throw ValidationException::withMessages(['status' => 'Hanya WO berstatus draft yang bisa dihapus.']);
        }
        $wo->delete();
    }

    private function generateWoNumber(string $tenantId): string
    {
        $prefix = 'WO-' . now()->format('Ymd') . '-';
        $count  = MfrWorkOrder::withoutGlobalScopes()->where('tenant_id', $tenantId)
            ->whereDate('created_at', today())->count();
        return $prefix . str_pad($count + 1, 4, '0', STR_PAD_LEFT);
    }
}
