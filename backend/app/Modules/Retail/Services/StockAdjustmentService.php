<?php

namespace App\Modules\Retail\Services;

use App\Modules\Retail\Models\StockAdjustment;
use App\Modules\Retail\Models\Product;
use App\Modules\Retail\Repositories\StockMovementRepository;
use App\Core\Services\TenantService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Exception;

class StockAdjustmentService
{
    public function __construct(
        protected StockMovementRepository $stockMovementRepository,
        protected TenantService $tenantService
    ) {}

    public function listAdjustments(int $perPage = 15)
    {
        return StockAdjustment::with('product')
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    public function processAdjustment(array $data): StockAdjustment
    {
        $tenant = $this->tenantService->getTenant();
        if (!$tenant) throw new Exception("Tenant context not found.");

        return DB::transaction(function () use ($data, $tenant) {
            $product = Product::findOrFail($data['product_id']);
            $systemStock = $product->stock;
            $physicalStock = (int) $data['physical_stock'];
            $difference = $physicalStock - $systemStock;

            // 1. Create adjustment record
            $adjustment = StockAdjustment::create([
                'tenant_id' => $tenant->id,
                'product_id' => $product->id,
                'type' => $data['type'] ?? 'OPNAME',
                'system_stock' => $systemStock,
                'physical_stock' => $physicalStock,
                'difference' => $difference,
                'notes' => $data['notes'] ?? null,
                'created_by' => Auth::id(),
            ]);

            // 2. Update product stock
            $product->stock = $physicalStock;
            $product->save();

            // 3. Record stock movement
            $this->stockMovementRepository->create([
                'tenant_id' => $tenant->id,
                'product_id' => $product->id,
                'type' => $difference >= 0 ? 'in' : 'out',
                'quantity' => abs($difference),
                'reference_type' => 'StockAdjustment',
                'reference_id' => $adjustment->id,
                'description' => ($data['type'] ?? 'OPNAME') . ': ' . ($data['notes'] ?? 'Manual adjustment'),
            ]);

            return $adjustment;
        });
    }
}
