<?php

namespace App\Modules\Retail\Models;

use App\Core\Traits\HasUuid;
use App\Core\Models\Tenant;
use App\Core\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use HasUuid, SoftDeletes;
    protected $table = 'retail_customers';

    protected $fillable = [
        'tenant_id',
        'name',
        'phone',
        'email',
        'address',
        'total_spent',
        'points',
        'visits',
        'last_visit',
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

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class, 'customer_id');
    }
}
