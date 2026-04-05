<?php

namespace App\Modules\Budidaya\Repositories;

use App\Modules\Budidaya\Models\BudidayaHarvest;

class BudidayaHarvestRepository
{
    public function getByCycle($cycleId)
    {
        return BudidayaHarvest::where('cycle_id', $cycleId)->orderBy('date', 'desc')->get();
    }

    public function create(array $data)
    {
        return BudidayaHarvest::create($data);
    }

    public function delete($id)
    {
        return BudidayaHarvest::destroy($id);
    }
}
