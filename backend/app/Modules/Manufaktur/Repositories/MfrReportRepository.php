<?php

namespace App\Modules\Manufaktur\Repositories;

use App\Modules\Manufaktur\Models\MfrSalesOrder;
use App\Modules\Manufaktur\Models\MfrWorkOrder;
use App\Modules\Manufaktur\Models\MfrFinishedProduct;
use Carbon\Carbon;

class MfrReportRepository
{
    public function profitLoss(string $from, string $to): array
    {
        $revenue = MfrSalesOrder::where('status', '!=', 'canceled')
            ->whereBetween('created_at', [$from, $to])->sum('total_amount');
        $cogs    = MfrSalesOrder::where('status', '!=', 'canceled')
            ->whereBetween('created_at', [$from, $to])->sum('total_hpp');
        $gross   = $revenue - $cogs;

        return [
            'revenue'       => $revenue,
            'cogs'          => $cogs,
            'gross_profit'  => $gross,
            'gross_margin'  => $revenue > 0 ? round(($gross / $revenue) * 100, 2) : 0,
        ];
    }

    public function hppPerProduct(): \Illuminate\Support\Collection
    {
        return MfrFinishedProduct::with('bom.items.rawMaterial')
            ->get()
            ->map(fn($p) => [
                'id'             => $p->id,
                'name'           => $p->name,
                'sku'            => $p->sku,
                'hpp'            => $p->hpp,
                'selling_price'  => $p->selling_price,
                'margin_percent' => $p->margin_percent,
                'stock_qty'      => $p->stock_qty,
                'bom_items'      => $p->bom?->items->map(fn($i) => [
                    'material'     => $i->rawMaterial->name ?? '',
                    'qty_per_unit' => $i->qty_per_unit,
                    'unit_cost'    => $i->unit_cost,
                    'subtotal'     => $i->qty_per_unit * $i->unit_cost,
                ]),
            ]);
    }

    public function marginAnalysis(): \Illuminate\Support\Collection
    {
        return MfrSalesOrder::with('items.finishedProduct')
            ->where('status', '!=', 'canceled')
            ->get()
            ->flatMap->items
            ->groupBy('finished_product_id')
            ->map(fn($items) => [
                'product'       => $items->first()->finishedProduct->name ?? '(deleted)',
                'qty_sold'      => $items->sum('qty'),
                'revenue'       => $items->sum('subtotal'),
                'hpp_total'     => $items->sum(fn($i) => $i->qty * $i->hpp_per_unit),
                'gross_profit'  => $items->sum('subtotal') - $items->sum(fn($i) => $i->qty * $i->hpp_per_unit),
            ])
            ->values();
    }

    public function woVariance(): \Illuminate\Database\Eloquent\Collection
    {
        return MfrWorkOrder::with('finishedProduct')
            ->where('status', 'completed')
            ->get()
            ->map(fn($wo) => [
                'wo_number'    => $wo->wo_number,
                'product'      => $wo->finishedProduct->name ?? '',
                'target_qty'   => $wo->target_qty,
                'produced_qty' => $wo->produced_qty,
                'hpp_estimate' => $wo->hpp_estimated,
                'hpp_actual'   => $wo->hpp_actual,
                'variance'     => $wo->hpp_actual - $wo->hpp_estimated,
            ]);
    }
}
