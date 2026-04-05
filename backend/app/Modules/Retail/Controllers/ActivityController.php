<?php

namespace App\Modules\Retail\Controllers;

use App\Core\Services\TenantService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ActivityController extends BaseRetailController
{
    protected $tenantService;

    public function __construct(TenantService $tenantService)
    {
        $this->tenantService = $tenantService;
    }

    /**
     * Get activity logs for the tenant
     */
    public function index(Request $request)
    {
        $tenant = $this->tenantService->getTenant();
        $tenantId = $tenant ? $tenant->id : null;

        // For now, return mock data since we don't have activity_logs table yet
        // In production, you would query from activity_logs table
        $activities = $this->getMockActivities($tenantId);

        return $this->successResponse($activities);
    }

    /**
     * Mock activities for demonstration
     * TODO: Replace with actual activity_logs table query
     */
    private function getMockActivities($tenantId)
    {
        $activities = [];

        // Get recent sales
        $recentSales = DB::table('retail_sales')
            ->where('tenant_id', $tenantId)
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        foreach ($recentSales as $sale) {
            $activities[] = [
                'id' => 'sale_' . $sale->id,
                'type' => 'sale',
                'description' => "Penjualan #{$sale->invoice_number} sebesar " . number_format($sale->total, 0, ',', '.'),
                'user_name' => 'Kasir',
                'created_at' => $sale->created_at,
                'metadata' => [
                    'invoice' => $sale->invoice_number,
                    'total' => $sale->total
                ]
            ];
        }

        // Get recent purchases
        $recentPurchases = DB::table('retail_purchases')
            ->where('tenant_id', $tenantId)
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        foreach ($recentPurchases as $purchase) {
            $activities[] = [
                'id' => 'purchase_' . $purchase->id,
                'type' => 'purchase',
                'description' => "Pembelian #{$purchase->invoice_number} sebesar " . number_format($purchase->total, 0, ',', '.'),
                'user_name' => 'Admin',
                'created_at' => $purchase->created_at,
                'metadata' => [
                    'invoice' => $purchase->invoice_number,
                    'total' => $purchase->total
                ]
            ];
        }

        // Get recent stock movements
        $recentStockMovements = DB::table('retail_stock_movements')
            ->join('retail_products', 'retail_stock_movements.product_id', '=', 'retail_products.id')
            ->where('retail_stock_movements.tenant_id', $tenantId)
            ->select('retail_stock_movements.*', 'retail_products.name as product_name')
            ->orderByDesc('retail_stock_movements.created_at')
            ->limit(5)
            ->get();

        foreach ($recentStockMovements as $movement) {
            $action = $movement->type === 'in' ? 'Stok masuk' : 'Stok keluar';
            $activities[] = [
                'id' => 'stock_' . $movement->id,
                'type' => 'stock',
                'description' => "{$action}: {$movement->product_name} ({$movement->quantity} unit)",
                'user_name' => 'System',
                'created_at' => $movement->created_at,
                'metadata' => [
                    'product' => $movement->product_name,
                    'quantity' => $movement->quantity,
                    'type' => $movement->type
                ]
            ];
        }

        // Sort by created_at descending
        usort($activities, function($a, $b) {
            return strtotime($b['created_at']) - strtotime($a['created_at']);
        });

        // Return top 50 activities
        return array_slice($activities, 0, 50);
    }
}
