<?php

namespace App\Modules\Category\Budidaya\Models;

use App\Core\Traits\HasUuid;
use App\Core\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Core\Models\Tenant;

class Harvest extends Model
{
    use HasFactory, HasUuid;

    protected $fillable = [
        'tenant_id',
        'production_cycle_id',
        'total_weight_kg',
        'total_quantity',
        'average_weight', // Calculated
        'harvest_date',
        'selling_price_per_kg',
    ];

    protected $casts = [
        'harvest_date' => 'date',
        'total_weight_kg' => 'decimal:2',
        'average_weight' => 'decimal:2',
        'selling_price_per_kg' => 'decimal:2',
        'total_quantity' => 'integer',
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

    public function sales()
    {
        return $this->hasMany(Sale::class);
    }
}
