<?php

namespace App\Modules\Budidaya\Services;

use App\Modules\Budidaya\Repositories\BudidayaCycleRepository;
use App\Modules\Budidaya\Repositories\BudidayaMonitoringRepository;
use App\Modules\Budidaya\Repositories\BudidayaHarvestRepository;
use App\Modules\Budidaya\Repositories\BudidayaCostRepository;
use Carbon\Carbon;

class BudidayaService
{
    protected $cycleRepo;
    protected $monitoringRepo;
    protected $harvestRepo;
    protected $costRepo;

    public function __construct(
        BudidayaCycleRepository $cycleRepo,
        BudidayaMonitoringRepository $monitoringRepo,
        BudidayaHarvestRepository $harvestRepo,
        BudidayaCostRepository $costRepo
    ) {
        $this->cycleRepo = $cycleRepo;
        $this->monitoringRepo = $monitoringRepo;
        $this->harvestRepo = $harvestRepo;
        $this->costRepo = $costRepo;
    }

    /**
     * Calculate and update metrics for a specific cycle
     */
    public function updateMetrics($cycleId)
    {
        $cycle = $this->cycleRepo->findById($cycleId);
        $monitorings = $this->monitoringRepo->getByCycle($cycleId);
        $harvests = $this->harvestRepo->getByCycle($cycleId);
        
        // 1. Calculate Mortality Rate
        $totalMortality = $monitorings->sum('mortality');
        $mortalityRate = ($totalMortality / $cycle->initial_quantity) * 100;

        // 2. Calculate Total Weight Gain & ADG
        $latestWeight = $monitorings->whereNotNull('average_weight')->first();
        if ($latestWeight) {
            $latestAvgWeight = $latestWeight->average_weight;
            $daysElapsed = Carbon::parse($cycle->start_date)->diffInDays(Carbon::parse($latestWeight->date)) ?: 1;
            $adg = ($latestAvgWeight - $cycle->initial_weight) / $daysElapsed;
        } else {
            $adg = 0;
        }

        // 3. Calculate FCR
        $totalFeed = $monitorings->sum('feed_quantity');
        $totalHarvestWeight = $harvests->sum('weight');
        
        // If not harvested yet, use estimated current biomass
        if ($totalHarvestWeight == 0 && $latestWeight) {
            $currentQuantity = $cycle->initial_quantity - $totalMortality;
            $totalHarvestWeight = ($currentQuantity * $latestWeight->average_weight) / 1000; // to kg
        }

        $weightGain = $totalHarvestWeight - (($cycle->initial_quantity * $cycle->initial_weight) / 1000);
        $fcr = $weightGain > 0 ? ($totalFeed / $weightGain) : 0;

        // Update cycle metrics
        $this->cycleRepo->update($cycleId, [
            'fcr' => round($fcr, 2),
            'adg' => round($adg, 2),
            'mortality_rate' => round($mortalityRate, 2)
        ]);
        
        return $cycle->fresh();
    }

    public function getCycleSummary($cycleId)
    {
        $cycle = $this->cycleRepo->findById($cycleId);
        $costs = $this->costRepo->getByCycle($cycleId);
        $harvests = $this->harvestRepo->getByCycle($cycleId);

        $totalCosts = $costs->sum('amount');
        $totalRevenue = $harvests->sum('total_revenue');
        $profit = $totalRevenue - $totalCosts;
        $roi = $totalCosts > 0 ? ($profit / $totalCosts) * 100 : 0;
        
        $totalWeight = $harvests->sum('weight');
        $hpp = $totalWeight > 0 ? ($totalCosts / $totalWeight) : 0;

        return [
            'cycle' => $cycle,
            'financials' => [
                'total_costs' => $totalCosts,
                'total_revenue' => $totalRevenue,
                'profit' => $profit,
                'roi' => round($roi, 2),
                'hpp_per_kg' => round($hpp, 2)
            ]
        ];
    }
}
