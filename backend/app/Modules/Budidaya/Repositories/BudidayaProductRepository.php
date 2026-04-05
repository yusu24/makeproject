<?php

namespace App\Modules\Budidaya\Repositories;

use App\Modules\Budidaya\Models\BudidayaProduct;

class BudidayaProductRepository
{
    public function getAll()
    {
        return BudidayaProduct::all();
    }

    public function findById($id)
    {
        return BudidayaProduct::findOrFail($id);
    }

    public function create(array $data)
    {
        return BudidayaProduct::create($data);
    }

    public function update($id, array $data)
    {
        $product = $this->findById($id);
        $product->update($data);
        return $product;
    }

    public function delete($id)
    {
        $product = $this->findById($id);
        return $product->delete();
    }
}
