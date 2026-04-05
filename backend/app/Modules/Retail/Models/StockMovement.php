<?php

namespace App\Modules\Retail\Models;

use App\Core\Models\Tenant;
use App\Core\Scopes\TenantScope;
use App\Core\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class StockMovement extends Model
{
    use HasUuid;
    protected $table = 'retail_stock_movements';

    protected $fillable = [
        'tenant_id',
        'product_id',
        'type',
        'quantity',
        'reference_type',
        'reference_id',
        'description',
    ];

    /**
     * The "booted" method of the model.
     */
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

    public function reference(): MorphTo
    {
        return $this->morphTo();
    }
}
