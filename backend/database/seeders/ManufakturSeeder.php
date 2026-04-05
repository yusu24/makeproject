<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Modules\Manufaktur\Models\MfrSupplier;
use App\Modules\Manufaktur\Models\MfrRawMaterial;
use App\Modules\Manufaktur\Models\MfrFinishedProduct;
use App\Modules\Manufaktur\Models\MfrWorkOrder;
use App\Modules\Manufaktur\Models\MfrSalesOrder;
use App\Core\Models\Tenant;
use Carbon\Carbon;

class ManufakturSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = Tenant::where('category', 'manufaktur')->first();
        if (!$tenant) {
            $tenant = Tenant::create(['name' => 'Pabrik Contoh', 'category' => 'manufaktur', 'status' => 'active']);
        }
        $tenantId = $tenant->id;

        // Use a simpler approach without mass deletion if it's failing
        $supplier = MfrSupplier::updateOrCreate(
            ['tenant_id' => $tenantId, 'name' => 'Supplier Utama'],
            ['phone' => '08123', 'email' => 's@s.com']
        );

        $kain = MfrRawMaterial::updateOrCreate(
            ['tenant_id' => $tenantId, 'name' => 'Kain'],
            ['supplier_id' => $supplier->id, 'unit' => 'meter', 'last_purchase_price' => 50000, 'stock_qty' => 100, 'reorder_point' => 10]
        );

        $kemeja = MfrFinishedProduct::updateOrCreate(
            ['tenant_id' => $tenantId, 'sku' => 'KMJ-001'],
            ['name' => 'Kemeja', 'category' => 'Pria', 'unit' => 'pcs', 'selling_price' => 200000, 'hpp' => 80000, 'stock_qty' => 10]
        );

        $bom = $kemeja->bom()->firstOrCreate(['tenant_id' => $tenantId], ['waste_percent' => 5]);
        $bom->items()->firstOrCreate(['raw_material_id' => $kain->id], ['qty_per_unit' => 1.5, 'unit_cost' => 50000]);

        // Minimal WO and SO
        $woNum = 'WO-' . date('Ymd') . '-001';
        MfrWorkOrder::firstOrCreate(
            ['tenant_id' => $tenantId, 'wo_number' => $woNum],
            ['finished_product_id' => $kemeja->id, 'target_qty' => 10, 'status' => 'in_progress', 'start_date' => now()]
        );

        $soNum = 'SO-' . date('Ymd') . '-001';
        MfrSalesOrder::firstOrCreate(
            ['tenant_id' => $tenantId, 'so_number' => $soNum],
            ['customer_name' => 'Umum', 'status' => 'done', 'total_amount' => 200000, 'total_hpp' => 80000]
        );
    }
}
