<?php

namespace App\Modules\Category\Budidaya\Services;

use App\Modules\Category\Budidaya\Models\{
    ProductionCycle, StockEntry, FeedLog, HealthLog, 
    MortalityLog, Harvest, Sale, BudidayaExpense
};
use Illuminate\Support\Facades\DB;
use Exception;

class BudidayaService
{
    /**
     * Create a new production cycle with initial stock.
     */
    public function createCycle(array $cycleData, array $stockData)
    {
        return DB::transaction(function () use ($cycleData, $stockData) {
            $cycle = ProductionCycle::create($cycleData);

            // Add initial stock entry
            $stockData['production_cycle_id'] = $cycle->id;
            $stockData['tenant_id'] = $cycle->tenant_id;
            StockEntry::create($stockData);

            return $cycle;
        });
    }

    /**
     * Add a feed log.
     */
    public function addFeedLog(ProductionCycle $cycle, array $data)
    {
        $this->ensureCycleIsActive($cycle);
        $data['production_cycle_id'] = $cycle->id;
        $data['tenant_id'] = $cycle->tenant_id;
        return FeedLog::create($data);
    }

    /**
     * Add a health log (treatment).
     */
    public function addHealthLog(ProductionCycle $cycle, array $data)
    {
        $this->ensureCycleIsActive($cycle);
        $data['production_cycle_id'] = $cycle->id;
        $data['tenant_id'] = $cycle->tenant_id;
        return HealthLog::create($data);
    }

    /**
     * Add a mortality log and update estimated stock if needed (logic can be extended).
     */
    public function addMortalityLog(ProductionCycle $cycle, array $data)
    {
        $this->ensureCycleIsActive($cycle);
        $data['production_cycle_id'] = $cycle->id;
        $data['tenant_id'] = $cycle->tenant_id;
        return MortalityLog::create($data);
    }

    /**
     * Add an expense log.
     */
    public function addExpense(ProductionCycle $cycle, array $data)
    {
        $this->ensureCycleIsActive($cycle);
        $data['production_cycle_id'] = $cycle->id;
        $data['tenant_id'] = $cycle->tenant_id;
        return BudidayaExpense::create($data);
    }

    /**
     * Record a harvest and update cycle status.
     */
    public function recordHarvest(ProductionCycle $cycle, array $data)
    {
        $this->ensureCycleIsActive($cycle);
        
        return DB::transaction(function () use ($cycle, $data) {
            $data['production_cycle_id'] = $cycle->id;
            $data['tenant_id'] = $cycle->tenant_id;
            
            // Calculate average weight if quantity > 0
            if ($data['total_quantity'] > 0) {
                $data['average_weight'] = ($data['total_weight_kg'] * 1000) / $data['total_quantity']; // in grams
            }

            $harvest = Harvest::create($data);

            // Update cycle status to harvested if it fits business logic
            // Or keep it active until closed manually.
            $cycle->update(['status' => 'harvested']);

            return $harvest;
        });
    }

    /**
     * Record a sale from a harvest.
     */
    public function recordSale(Harvest $harvest, array $data)
    {
        $data['harvest_id'] = $harvest->id;
        $data['tenant_id'] = $harvest->tenant_id;
        $data['total_amount'] = $harvest->total_weight_kg * $harvest->selling_price_per_kg; // Auto calculate or override?
        // Assuming validation is handled in controller/request
        
        return Sale::create($data);
    }

    /**
     * Close the cycle manually.
     */
    public function closeCycle(ProductionCycle $cycle)
    {
        // Check if all sales are paid or other conditions
        $cycle->update(['status' => 'closed', 'estimated_harvest_date' => now()]);
        return $cycle;
    }

    protected function ensureCycleIsActive(ProductionCycle $cycle)
    {
        if ($cycle->status === 'closed') {
            throw new Exception("Cannot add logs to a closed cycle.");
        }
    }
}
