<?php

namespace App\Modules\Retail\Models;

use App\Core\Traits\HasUuid;
use App\Core\Models\Tenant;
use App\Core\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Supplier extends Model
{
    use HasUuid, SoftDeletes;
    protected $table = 'retail_suppliers';

    protected $fillable = [
        'tenant_id',
        'name',
        'contact',
        'phone',
        'email',
        'address',
        'status',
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

    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class, 'supplier_id');
    }
}
