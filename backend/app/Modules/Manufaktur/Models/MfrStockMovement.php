<?php

namespace App\Modules\Manufaktur\Models;

use App\Core\Scopes\TenantScope;
use App\Core\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;

class MfrStockMovement extends Model
{
    use HasUuid;

    protected $table = 'mfr_stock_movements';

    protected $fillable = [
        'tenant_id', 'item_type', 'item_id',
        'movement_type', 'reference_type', 'reference_id',
        'qty', 'unit_cost', 'stock_after', 'notes',
    ];

    protected $casts = [
        'qty'         => 'float',
        'unit_cost'   => 'float',
        'stock_after' => 'float',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope(new TenantScope());
    }
}
