<?php

namespace App\Modules\Retail\Repositories;

use App\Modules\Retail\Models\ProductDiscount;
use App\Core\Services\TenantService;

class ProductDiscountRepository
{
    protected $tenantService;

    public function __construct(TenantService $tenantService)
    {
        $this->tenantService = $tenantService;
    }

    public function getAll($filters = [])
    {
        $query = ProductDiscount::where('tenant_id', $this->tenantService->getTenantId())
            ->with('product');

        if (isset($filters['product_id'])) {
            $query->where('product_id', $filters['product_id']);
        }

        if (isset($filters['active_only']) && $filters['active_only']) {
            $today = now()->format('Y-m-d');
            $query->where('is_active', true)
                  ->where('start_date', '<=', $today)
                  ->where('end_date', '>=', $today);
        }

        return $query->get();
    }

    public function create(array $data)
    {
        $data['tenant_id'] = $this->tenantService->getTenantId();
        return ProductDiscount::create($data);
    }

    public function update(ProductDiscount $discount, array $data)
    {
        $discount->update($data);
        return $discount;
    }

    public function delete(ProductDiscount $discount)
    {
        return $discount->delete();
    }
}
