<?php

namespace App\Modules\Retail\Repositories;

use App\Modules\Retail\Models\StockMovement;
use Illuminate\Database\Eloquent\Collection;

class StockMovementRepository
{
    public function getAll(): Collection
    {
        return StockMovement::with('product')->latest()->get();
    }

    public function getByProduct(string $productId): Collection
    {
        return StockMovement::where('product_id', $productId)->latest()->get();
    }

    public function create(array $data): StockMovement
    {
        return \Illuminate\Support\Facades\DB::transaction(function () use ($data) {
            $movement = StockMovement::create($data);
            
            // Adjust product stock
            $product = \App\Modules\Retail\Models\Product::find($data['product_id']);
            if ($product) {
                if ($data['type'] === 'in') {
                    $product->increment('stock', $data['quantity']);
                } else {
                    $product->decrement('stock', $data['quantity']);
                }
            }
            
            return $movement;
        });
    }
}
