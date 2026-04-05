<?php

namespace App\Modules\Jasa\Models;

use App\Core\Scopes\TenantScope;
use App\Core\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class JasaEmployee extends Model
{
    use HasUuid, SoftDeletes;

    protected $table = 'jasa_employees';

    protected $fillable = [
        'tenant_id',
        'user_id',
        'name',
        'phone',
        'email',
        'role',
        'commission_percent',
        'base_salary',
        'is_active',
    ];

    protected $casts = [
        'commission_percent' => 'decimal:2',
        'base_salary' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope(new TenantScope());
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(JasaBooking::class, 'employee_id');
    }

    public function workOrders(): HasMany
    {
        return $this->hasMany(JasaWorkOrder::class, 'employee_id');
    }

    public function commissions(): HasMany
    {
        return $this->hasMany(JasaCommission::class, 'employee_id');
    }
}
