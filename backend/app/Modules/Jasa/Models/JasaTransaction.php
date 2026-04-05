<?php

namespace App\Modules\Jasa\Models;

use App\Core\Scopes\TenantScope;
use App\Core\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class JasaTransaction extends Model
{
    use HasUuid, SoftDeletes;

    protected $table = 'jasa_transactions';

    protected $fillable = [
        'tenant_id',
        'booking_id',
        'customer_id',
        'invoice_number',
        'transaction_date',
        'subtotal',
        'discount_amount',
        'tax_amount',
        'total_amount',
        'paid_amount',
        'payment_method',
        'payment_status',
        'status',
        'notes',
    ];

    protected $casts = [
        'transaction_date' => 'date',
        'subtotal' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope(new TenantScope());
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(JasaCustomer::class, 'customer_id');
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(JasaBooking::class, 'booking_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(JasaTransactionItem::class, 'transaction_id');
    }

    public function workOrder(): HasOne
    {
        return $this->hasOne(JasaWorkOrder::class, 'transaction_id');
    }

    public function commissions(): HasMany
    {
        return $this->hasMany(JasaCommission::class, 'transaction_id');
    }

    public function getRemainingAmountAttribute(): float
    {
        return (float) $this->total_amount - (float) $this->paid_amount;
    }
}
