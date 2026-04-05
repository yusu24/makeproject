<?php

namespace App\Modules\Budidaya\Models;

use App\Core\Models\Tenant;
use App\Core\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Core\Traits\HasUuid;

class BudidayaHarvest extends Model
{
    use HasUuid;

    protected $table = 'budidaya_harvests';

    protected $fillable = [
        'tenant_id',
        'cycle_id',
        'date',
        'quantity',
        'weight',
        'price_per_kg',
        'total_revenue',
        'buyer_name',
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

    public function cycle(): BelongsTo
    {
        return $this->belongsTo(BudidayaCycle::class, 'cycle_id');
    }
}
