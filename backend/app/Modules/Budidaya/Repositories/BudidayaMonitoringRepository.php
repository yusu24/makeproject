<?php

namespace App\Modules\Budidaya\Repositories;

use App\Modules\Budidaya\Models\BudidayaMonitoring;

class BudidayaMonitoringRepository
{
    public function getByCycle($cycleId)
    {
        return BudidayaMonitoring::where('cycle_id', $cycleId)->orderBy('date', 'desc')->get();
    }

    public function create(array $data)
    {
        return BudidayaMonitoring::create($data);
    }

    public function delete($id)
    {
        return BudidayaMonitoring::destroy($id);
    }
}
