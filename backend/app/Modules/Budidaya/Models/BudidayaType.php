<?php

namespace App\Modules\Budidaya\Models;

use App\Core\Models\Tenant;
use App\Core\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Core\Traits\HasUuid;
use Illuminate\Database\Eloquent\SoftDeletes;

class BudidayaType extends Model
{
    use HasUuid, SoftDeletes;

    protected $table = 'budidaya_types';

    protected $fillable = [
        'tenant_id',
        'name',
        'category',
        'icon',
        'description',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope(new TenantScope());
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function cycles(): HasMany
    {
        return $this->hasMany(BudidayaCycle::class, 'type_id');
    }
}
