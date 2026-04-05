<?php

namespace App\Modules\Budidaya\Repositories;

use App\Modules\Budidaya\Models\BudidayaCost;

class BudidayaCostRepository
{
    public function getByCycle($cycleId)
    {
        return BudidayaCost::where('cycle_id', $cycleId)->orderBy('date', 'desc')->get();
    }

    public function create(array $data)
    {
        return BudidayaCost::create($data);
    }

    public function delete($id)
    {
        return BudidayaCost::destroy($id);
    }
}
