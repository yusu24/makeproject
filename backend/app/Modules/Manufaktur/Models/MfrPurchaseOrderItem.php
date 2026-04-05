<?php

namespace App\Modules\Manufaktur\Models;

use App\Core\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MfrPurchaseOrderItem extends Model
{
    use HasUuid;

    protected $table = 'mfr_purchase_order_items';

    protected $fillable = [
        'purchase_order_id', 'raw_material_id', 'qty_ordered', 'qty_received', 'unit_price', 'subtotal',
    ];

    protected $casts = [
        'qty_ordered'  => 'float',
        'qty_received' => 'float',
        'unit_price'   => 'float',
        'subtotal'     => 'float',
    ];

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(MfrPurchaseOrder::class, 'purchase_order_id');
    }

    public function rawMaterial(): BelongsTo
    {
        return $this->belongsTo(MfrRawMaterial::class, 'raw_material_id');
    }
}
