<?php

namespace App\Modules\Budidaya\Models;

use App\Core\Models\Tenant;
use App\Core\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Core\Traits\HasUuid;
use Illuminate\Database\Eloquent\SoftDeletes;

class BudidayaSupplier extends Model
{
    use HasUuid, SoftDeletes;

    protected $table = 'budidaya_suppliers';

    protected $fillable = [
        'tenant_id',
        'name',
        'contact',
        'address',
        'type',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope(new TenantScope());
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
