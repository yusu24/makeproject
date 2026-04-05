<?php

namespace App\Modules\Retail\Models;

use App\Core\Models\Tenant;
use App\Core\Scopes\TenantScope;
use App\Core\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockAdjustment extends Model
{
    use HasUuid;
    protected $table = 'retail_stock_adjustments';

    protected $fillable = [
        'tenant_id',
        'product_id',
        'type',
        'system_stock',
        'physical_stock',
        'difference',
        'notes',
        'created_by',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope(new TenantScope());
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
}
