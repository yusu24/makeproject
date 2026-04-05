<?php

namespace App\Modules\Budidaya\Repositories;

use App\Modules\Budidaya\Models\BudidayaCycle;

class BudidayaCycleRepository
{
    public function getAll()
    {
        return BudidayaCycle::with(['type', 'location'])
            ->withSum('costs as total_costs', 'amount')
            ->withSum('harvests as total_revenue', 'total_revenue')
            ->get();
    }

    public function findById($id)
    {
        return BudidayaCycle::with(['type', 'location', 'monitorings', 'waterQualities', 'costs', 'harvests'])->findOrFail($id);
    }

    public function create(array $data)
    {
        return BudidayaCycle::create($data);
    }

    public function update($id, array $data)
    {
        $cycle = $this->findById($id);
        $cycle->update($data);
        return $cycle;
    }

    public function delete($id)
    {
        $cycle = $this->findById($id);
        return $cycle->delete();
    }
}
