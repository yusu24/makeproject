<?php

namespace App\Modules\Budidaya\Repositories;

use App\Modules\Budidaya\Models\BudidayaWaterQuality;

class BudidayaWaterQualityRepository
{
    public function getByCycle($cycleId)
    {
        return BudidayaWaterQuality::where('cycle_id', $cycleId)->orderBy('date', 'desc')->get();
    }

    public function create(array $data)
    {
        return BudidayaWaterQuality::create($data);
    }

    public function delete($id)
    {
        return BudidayaWaterQuality::destroy($id);
    }
}
