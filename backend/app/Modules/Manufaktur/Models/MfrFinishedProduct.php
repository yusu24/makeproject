<?php

namespace App\Modules\Manufaktur\Models;

use App\Core\Scopes\TenantScope;
use App\Core\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MfrFinishedProduct extends Model
{
    use HasUuid, SoftDeletes;

    protected $table = 'mfr_finished_products';

    protected $fillable = [
        'tenant_id', 'name', 'sku', 'category', 'unit',
        'selling_price', 'hpp', 'stock_qty', 'margin_percent', 'is_active', 'notes',
    ];

    protected $casts = [
        'selling_price'  => 'float',
        'hpp'            => 'float',
        'stock_qty'      => 'float',
        'margin_percent' => 'float',
        'is_active'      => 'boolean',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope(new TenantScope());
    }

    public function bom(): HasOne
    {
        return $this->hasOne(MfrBillOfMaterial::class, 'finished_product_id');
    }

    public function workOrders(): HasMany
    {
        return $this->hasMany(MfrWorkOrder::class, 'finished_product_id');
    }

    public function recalculateMargin(): void
    {
        if ($this->selling_price > 0 && $this->hpp > 0) {
            $this->margin_percent = (($this->selling_price - $this->hpp) / $this->selling_price) * 100;
        }
    }
}
