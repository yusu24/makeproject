<?php

namespace App\Modules\Retail\Models;

use App\Core\Models\Tenant;
use App\Core\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

use App\Core\Traits\HasUuid;
use Illuminate\Database\Eloquent\SoftDeletes;

class Purchase extends Model
{
    use HasUuid, SoftDeletes;
    protected $table = 'retail_purchases';

    protected $fillable = [
        'tenant_id',
        'supplier_id',
        'invoice_number',
        'total',
        'amount_paid',
        'payment_method',
        'status',
        'notes',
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

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseItem::class, 'purchase_id');
    }
}
