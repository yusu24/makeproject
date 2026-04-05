<?php

namespace App\Modules\Category\Budidaya\Models;

use App\Core\Traits\HasUuid;
use App\Core\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Core\Models\Tenant;

class StockEntry extends Model
{
    use HasFactory, HasUuid;

    protected $fillable = [
        'tenant_id',
        'production_cycle_id',
        'quantity',
        'average_weight',
        'purchase_price',
        'supplier',
        'purchase_date',
    ];

    protected $casts = [
        'purchase_date' => 'date',
        'average_weight' => 'decimal:2',
        'purchase_price' => 'decimal:2',
    ];

    protected static function booted()
    {
        static::addGlobalScope(new TenantScope);
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function productionCycle()
    {
        return $this->belongsTo(ProductionCycle::class);
    }
}
