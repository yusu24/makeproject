<?php

namespace App\Modules\Manufaktur\Models;

use App\Core\Scopes\TenantScope;
use App\Core\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MfrPurchaseOrder extends Model
{
    use HasUuid, SoftDeletes;

    protected $table = 'mfr_purchase_orders';

    protected $fillable = [
        'tenant_id', 'supplier_id', 'po_number', 'status',
        'total_amount', 'order_date', 'expected_date', 'received_date', 'notes',
    ];

    protected $casts = [
        'total_amount'  => 'float',
        'order_date'    => 'date',
        'expected_date' => 'date',
        'received_date' => 'date',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope(new TenantScope());
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(MfrSupplier::class, 'supplier_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(MfrPurchaseOrderItem::class, 'purchase_order_id');
    }
}
