<?php

namespace App\Modules\Budidaya\Repositories;

use App\Modules\Budidaya\Models\BudidayaLocation;

class BudidayaLocationRepository
{
    public function getAll()
    {
        return BudidayaLocation::all();
    }

    public function findById($id)
    {
        return BudidayaLocation::findOrFail($id);
    }

    public function create(array $data)
    {
        return BudidayaLocation::create($data);
    }

    public function update($id, array $data)
    {
        $location = $this->findById($id);
        $location->update($data);
        return $location;
    }

    public function delete($id)
    {
        $location = $this->findById($id);
        return $location->delete();
    }
}
