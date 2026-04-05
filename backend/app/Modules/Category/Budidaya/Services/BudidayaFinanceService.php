<?php

namespace App\Modules\Category\Budidaya\Services;

use App\Modules\Category\Budidaya\Models\ProductionCycle;

class BudidayaFinanceService
{
    public function getCycleFinancialSummary(ProductionCycle $cycle)
    {
        // 1. Calculate Total Costs (Modal)
        $stockCost = $cycle->stockEntries->sum(function ($entry) {
            return $entry->quantity * $entry->purchase_price; // Assuming price is per unit
        });

        $feedCost = $cycle->feedLogs->sum('cost');
        $healthCost = $cycle->healthLogs->sum('cost');
        $expenseCost = $cycle->expenses->sum('amount');

        $totalCost = $stockCost + $feedCost + $healthCost + $expenseCost;

        // 2. Calculate Revenue
        // Revenue comes from SALES, not just harvest value.
        // Assuming we want realized revenue from paid sales? Or all sales?
        // Let's take all sales linked to harvests of this cycle.
        $revenue = $cycle->harvests->flatMap->sales->sum('total_amount');

        // 3. Profit / Loss
        $profit = $revenue - $totalCost;

        // 4. HPP per Kg (Cost of Goods Sold per Kg)
        // Total Modal / Total Harvest Weight
        $totalHarvestWeight = $cycle->harvests->sum('total_weight_kg');
        
        $hppPerKg = 0;
        if ($totalHarvestWeight > 0) {
            $hppPerKg = $totalCost / $totalHarvestWeight;
        }

        return [
            'total_cost' => $totalCost,
            'breakdown_cost' => [
                'stock' => $stockCost,
                'feed' => $feedCost,
                'health' => $healthCost,
                'labor_and_others' => $expenseCost
            ],
            'revenue' => $revenue,
            'profit' => $profit,
            'total_harvest_weight' => $totalHarvestWeight,
            'hpp_per_kg' => $hppPerKg,
            'margin_percentage' => $revenue > 0 ? ($profit / $revenue) * 100 : 0
        ];
    }
}
