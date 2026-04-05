<?php

namespace App\Modules\Manufaktur\Models;

use App\Core\Scopes\TenantScope;
use App\Core\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MfrRawMaterial extends Model
{
    use HasUuid, SoftDeletes;

    protected $table = 'mfr_raw_materials';

    protected $fillable = [
        'tenant_id', 'supplier_id', 'name', 'unit',
        'stock_qty', 'reorder_point', 'last_purchase_price', 'notes', 'is_active',
    ];

    protected $casts = [
        'stock_qty'           => 'float',
        'reorder_point'       => 'float',
        'last_purchase_price' => 'float',
        'is_active'           => 'boolean',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope(new TenantScope());
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(MfrSupplier::class, 'supplier_id');
    }

    public function bomItems(): HasMany
    {
        return $this->hasMany(MfrBomItem::class, 'raw_material_id');
    }

    public function isLowStock(): bool
    {
        return $this->stock_qty <= $this->reorder_point;
    }
}
