<?php

namespace App\Modules\Retail\Repositories;

use App\Modules\Retail\Models\Supplier;

class SupplierRepository
{
    public function getAll(int $perPage = 15)
    {
        return Supplier::latest()->paginate($perPage);
    }

    public function findById(string $id)
    {
        return Supplier::find($id);
    }

    public function create(array $data)
    {
        return Supplier::create($data);
    }

    public function update(string $id, array $data)
    {
        $supplier = $this->findById($id);
        if ($supplier) {
            $supplier->update($data);
            return $supplier;
        }
        return null;
    }

    public function delete(string $id)
    {
        $supplier = $this->findById($id);
        if ($supplier) {
            return $supplier->delete();
        }
        return false;
    }
}
