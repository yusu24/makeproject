<?php

namespace App\Modules\Budidaya\Repositories;

use App\Modules\Budidaya\Models\BudidayaType;

class BudidayaTypeRepository
{
    public function getAll()
    {
        return BudidayaType::all();
    }

    public function findById($id)
    {
        return BudidayaType::findOrFail($id);
    }

    public function create(array $data)
    {
        return BudidayaType::create($data);
    }

    public function update($id, array $data)
    {
        $type = $this->findById($id);
        $type->update($data);
        return $type;
    }

    public function delete($id)
    {
        $type = $this->findById($id);
        return $type->delete();
    }
}
