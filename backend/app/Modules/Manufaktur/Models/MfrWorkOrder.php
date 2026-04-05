<?php

namespace App\Modules\Manufaktur\Models;

use App\Core\Scopes\TenantScope;
use App\Core\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MfrWorkOrder extends Model
{
    use HasUuid, SoftDeletes;

    protected $table = 'mfr_work_orders';

    protected $fillable = [
        'tenant_id', 'finished_product_id', 'wo_number',
        'target_qty', 'produced_qty', 'start_date', 'due_date', 'completed_date',
        'status', 'labor_cost', 'overhead_cost', 'hpp_estimated', 'hpp_actual', 'notes',
    ];

    protected $casts = [
        'target_qty'    => 'float',
        'produced_qty'  => 'float',
        'labor_cost'    => 'float',
        'overhead_cost' => 'float',
        'hpp_estimated' => 'float',
        'hpp_actual'    => 'float',
        'start_date'    => 'date',
        'due_date'      => 'date',
        'completed_date'=> 'date',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope(new TenantScope());
    }

    public function finishedProduct(): BelongsTo
    {
        return $this->belongsTo(MfrFinishedProduct::class, 'finished_product_id');
    }

    public function materials(): HasMany
    {
        return $this->hasMany(MfrWorkOrderMaterial::class, 'work_order_id');
    }
}
