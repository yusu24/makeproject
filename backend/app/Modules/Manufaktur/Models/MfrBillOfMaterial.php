<?php

namespace App\Modules\Manufaktur\Models;

use App\Core\Scopes\TenantScope;
use App\Core\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MfrBillOfMaterial extends Model
{
    use HasUuid;

    protected $table = 'mfr_bill_of_materials';

    protected $fillable = [
        'tenant_id', 'finished_product_id', 'estimated_cost', 'waste_percent', 'notes',
    ];

    protected $casts = [
        'estimated_cost' => 'float',
        'waste_percent'  => 'float',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope(new TenantScope());
    }

    public function finishedProduct(): BelongsTo
    {
        return $this->belongsTo(MfrFinishedProduct::class, 'finished_product_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(MfrBomItem::class, 'bom_id');
    }

    public function recalculateCost(): void
    {
        $base = $this->items->sum(fn($i) => $i->qty_per_unit * $i->unit_cost);
        $this->estimated_cost = $base * (1 + ($this->waste_percent / 100));
        $this->save();
    }
}
