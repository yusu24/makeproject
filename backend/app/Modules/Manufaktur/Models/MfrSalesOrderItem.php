<?php

namespace App\Modules\Manufaktur\Models;

use App\Core\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MfrSalesOrderItem extends Model
{
    use HasUuid;

    protected $table = 'mfr_sales_order_items';

    protected $fillable = [
        'sales_order_id', 'finished_product_id', 'qty', 'unit_price', 'hpp_per_unit', 'subtotal',
    ];

    protected $casts = [
        'qty'          => 'float',
        'unit_price'   => 'float',
        'hpp_per_unit' => 'float',
        'subtotal'     => 'float',
    ];

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(MfrSalesOrder::class, 'sales_order_id');
    }

    public function finishedProduct(): BelongsTo
    {
        return $this->belongsTo(MfrFinishedProduct::class, 'finished_product_id');
    }
}
