<?php

namespace App\Modules\Retail\Repositories;

use App\Modules\Retail\Models\Purchase;
use App\Modules\Retail\Models\PurchaseItem;
use Illuminate\Support\Facades\DB;

class PurchaseRepository
{
    public function getAll(int $perPage = 15)
    {
        return Purchase::with(['supplier', 'items.product'])->latest()->paginate($perPage);
    }

    public function findById(string $id)
    {
        return Purchase::with(['supplier', 'items.product'])->find($id);
    }

    public function create(array $data, array $items)
    {
        return DB::transaction(function () use ($data, $items) {
            $purchase = Purchase::create($data);

            foreach ($items as $item) {
                $purchase->items()->create([
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'cost' => $item['cost'],
                    'subtotal' => $item['cost'] * $item['quantity'],
                ]);
            }

            return $purchase->load('items.product');
        });
    }

    public function updateStatus(string $id, string $status)
    {
        $purchase = $this->findById($id);
        if ($purchase) {
            $purchase->update(['status' => $status]);
            return $purchase;
        }
        return null;
    }
}
