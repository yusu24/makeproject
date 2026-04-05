<?php

namespace App\Modules\Retail\Repositories;

use App\Modules\Retail\Models\Product;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class ProductRepository
{
    public function getAll(int $perPage = 15): LengthAwarePaginator
    {
        return Product::with(['category', 'activeDiscount'])->latest()->paginate($perPage);
    }

    public function findById(string $id): ?Product
    {
        return Product::with(['category', 'activeDiscount'])->find($id);
    }

    public function create(array $data): Product
    {
        return Product::create($data);
    }

    public function update(string $id, array $data): bool
    {
        $product = Product::find($id);
        if (!$product) return false;
        return $product->update($data);
    }

    public function delete(string $id): bool
    {
        $product = Product::find($id);
        if (!$product) return false;
        return $product->delete();
    }

    public function updateStock(string $id, int $quantity): bool
    {
        $product = Product::find($id);
        if (!$product) return false;
        
        $product->stock += $quantity;
        return $product->save();
    }

    public function getLowStock(int $limit = 5): Collection
    {
        return Product::whereColumn('stock', '<=', 'min_stock')
            ->orWhere('stock', '=', 0)
            ->limit($limit)
            ->get();
    }
}
