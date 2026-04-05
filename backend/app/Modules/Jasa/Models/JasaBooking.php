<?php

namespace App\Modules\Jasa\Models;

use App\Core\Scopes\TenantScope;
use App\Core\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class JasaBooking extends Model
{
    use HasUuid, SoftDeletes;

    protected $table = 'jasa_bookings';

    protected $fillable = [
        'tenant_id',
        'customer_id',
        'employee_id',
        'booking_number',
        'scheduled_at',
        'duration_minutes',
        'status',
        'notes',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope(new TenantScope());
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(JasaCustomer::class, 'customer_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(JasaEmployee::class, 'employee_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(JasaBookingItem::class, 'booking_id');
    }

    public function transaction(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(JasaTransaction::class, 'booking_id');
    }
}
