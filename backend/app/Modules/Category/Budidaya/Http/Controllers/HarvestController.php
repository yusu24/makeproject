<?php

namespace App\Modules\Category\Budidaya\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Category\Budidaya\Models\ProductionCycle;
use App\Modules\Category\Budidaya\Services\BudidayaService;
use Illuminate\Http\Request;

class HarvestController extends Controller
{
    protected $service;

    public function __construct(BudidayaService $service)
    {
        $this->service = $service;
    }

    public function store(Request $request, $cycleId)
    {
        $cycle = ProductionCycle::findOrFail($cycleId);

        $validated = $request->validate([
            'harvest_date' => 'required|date',
            'total_weight_kg' => 'required|numeric|min:0',
            'total_quantity' => 'required|integer|min:0',
            'selling_price_per_kg' => 'required|numeric|min:0',
            // Optional Sale immediately
            'create_sale' => 'boolean',
            'buyer_name' => 'required_if:create_sale,true|nullable|string',
            'payment_status' => 'required_if:create_sale,true|in:pending,paid,failed',
            'payment_date' => 'nullable|date',
        ]);

        $harvestData = [
            'harvest_date' => $validated['harvest_date'],
            'total_weight_kg' => $validated['total_weight_kg'],
            'total_quantity' => $validated['total_quantity'],
            'selling_price_per_kg' => $validated['selling_price_per_kg'],
        ];

        $harvest = $this->service->recordHarvest($cycle, $harvestData);

        if ($request->boolean('create_sale')) {
            $saleData = [
                'buyer_name' => $validated['buyer_name'],
                'payment_status' => $validated['payment_status'],
                'payment_date' => $validated['payment_date'] ?? ($validated['payment_status'] === 'paid' ? now() : null),
                // total_amount is calculated in service
            ];
            $this->service->recordSale($harvest, $saleData);
        }

        return response()->json($harvest->load('sales'), 201);
    }
}
