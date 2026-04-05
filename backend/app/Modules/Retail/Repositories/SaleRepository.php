<?php

namespace App\Modules\Retail\Repositories;

use App\Modules\Retail\Models\Sale;
use App\Modules\Retail\Models\SaleItem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SaleRepository
{
    public function getAll(): Collection
    {
        return Sale::with(['customer', 'items.product'])->latest()->get();
    }

    public function paginate(int $perPage = 15)
    {
        return Sale::with(['customer', 'items.product'])->latest()->paginate($perPage);
    }

    public function getRecent(int $limit = 5): Collection
    {
        return Sale::with(['customer'])->latest()->limit($limit)->get();
    }

    public function findById(string $id): ?Sale
    {
        return Sale::with(['customer', 'items.product'])->find($id);
    }

    public function create(array $data, array $items): Sale
    {
        return DB::transaction(function () use ($data, $items) {
            $sale = Sale::create($data);

            foreach ($items as $item) {
                $sale->items()->create([
                    'product_id' => $item['product_id'],
                    'product_name' => $item['product_name'],
                    'quantity' => $item['qty'],
                    'price' => $item['price'],
                    'subtotal' => $item['price'] * $item['qty'],
                ]);
            }

            return $sale->load('items.product');
        });
    }

    public function updateStatus(string $id, string $status): bool
    {
        return Sale::where('id', $id)->update(['status' => $status]);
    }
}
