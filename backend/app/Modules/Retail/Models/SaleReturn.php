<?php

namespace App\Modules\Retail\Models;

use App\Core\Models\Tenant;
use App\Core\Scopes\TenantScope;
use App\Core\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SaleReturn extends Model
{
    use HasUuid;
    protected $table = 'retail_sale_returns';

    protected $fillable = [
        'tenant_id',
        'sale_id',
        'total_refund',
        'refund_method',
        'reason',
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

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class, 'sale_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleReturnItem::class, 'sale_return_id');
    }
}
