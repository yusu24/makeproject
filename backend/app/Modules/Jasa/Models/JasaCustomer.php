<?php

namespace App\Modules\Jasa\Models;

use App\Core\Scopes\TenantScope;
use App\Core\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class JasaCustomer extends Model
{
    use HasUuid, SoftDeletes;

    protected $table = 'jasa_customers';

    protected $fillable = [
        'tenant_id',
        'name',
        'phone',
        'email',
        'address',
        'notes',
        'total_transactions',
        'total_spent',
        'last_transaction_at',
    ];

    protected $casts = [
        'total_spent' => 'decimal:2',
        'last_transaction_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope(new TenantScope());
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(JasaBooking::class, 'customer_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(JasaTransaction::class, 'customer_id');
    }

    public function workOrders(): HasMany
    {
        return $this->hasMany(JasaWorkOrder::class, 'customer_id');
    }
}
