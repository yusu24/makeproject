<?php

namespace App\Modules\Manufaktur\Models;

use App\Core\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MfrWorkOrderMaterial extends Model
{
    use HasUuid;

    protected $table = 'mfr_work_order_materials';

    protected $fillable = [
        'work_order_id', 'raw_material_id', 'qty_planned', 'qty_actual', 'unit_cost',
    ];

    protected $casts = [
        'qty_planned' => 'float',
        'qty_actual'  => 'float',
        'unit_cost'   => 'float',
    ];

    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(MfrWorkOrder::class, 'work_order_id');
    }

    public function rawMaterial(): BelongsTo
    {
        return $this->belongsTo(MfrRawMaterial::class, 'raw_material_id');
    }
}
