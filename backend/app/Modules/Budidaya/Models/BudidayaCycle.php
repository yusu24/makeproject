<?php

namespace App\Modules\Budidaya\Models;

use App\Core\Models\Tenant;
use App\Core\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Core\Traits\HasUuid;
use Illuminate\Database\Eloquent\SoftDeletes;

class BudidayaCycle extends Model
{
    use HasUuid, SoftDeletes;

    protected $table = 'budidaya_cycles';

    protected $fillable = [
        'tenant_id',
        'type_id',
        'location_id',
        'name',
        'start_date',
        'end_date',
        'initial_quantity',
        'initial_weight',
        'target_weight',
        'status',
        'fcr',
        'adg',
        'mortality_rate',
        'notes',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope(new TenantScope());
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(BudidayaType::class, 'type_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(BudidayaLocation::class, 'location_id');
    }

    public function monitorings(): HasMany
    {
        return $this->hasMany(BudidayaMonitoring::class, 'cycle_id');
    }

    public function waterQualities(): HasMany
    {
        return $this->hasMany(BudidayaWaterQuality::class, 'cycle_id');
    }

    public function costs(): HasMany
    {
        return $this->hasMany(BudidayaCost::class, 'cycle_id');
    }

    public function harvests(): HasMany
    {
        return $this->hasMany(BudidayaHarvest::class, 'cycle_id');
    }
}
