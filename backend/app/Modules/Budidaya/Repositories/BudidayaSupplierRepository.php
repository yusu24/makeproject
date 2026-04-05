<?php

namespace App\Modules\Budidaya\Repositories;

use App\Modules\Budidaya\Models\BudidayaSupplier;

class BudidayaSupplierRepository
{
    public function getAll()
    {
        return BudidayaSupplier::all();
    }

    public function findById($id)
    {
        return BudidayaSupplier::findOrFail($id);
    }

    public function create(array $data)
    {
        return BudidayaSupplier::create($data);
    }

    public function update($id, array $data)
    {
        $supplier = $this->findById($id);
        $supplier->update($data);
        return $supplier;
    }

    public function delete($id)
    {
        $supplier = $this->findById($id);
        return $supplier->delete();
    }
}
