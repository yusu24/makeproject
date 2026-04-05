<?php

namespace App\Modules\Manufaktur\Models;

use App\Core\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MfrBomItem extends Model
{
    use HasUuid;

    protected $table = 'mfr_bom_items';

    protected $fillable = [
        'bom_id', 'raw_material_id', 'qty_per_unit', 'unit_cost',
    ];

    protected $casts = [
        'qty_per_unit' => 'float',
        'unit_cost'    => 'float',
    ];

    public function bom(): BelongsTo
    {
        return $this->belongsTo(MfrBillOfMaterial::class, 'bom_id');
    }

    public function rawMaterial(): BelongsTo
    {
        return $this->belongsTo(MfrRawMaterial::class, 'raw_material_id');
    }
}
