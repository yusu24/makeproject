<?php

namespace App\Modules\Category\Budidaya\Models;

use App\Core\Traits\HasUuid;
use App\Core\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Core\Models\Tenant;

class ProductionCycle extends Model
{
    use HasFactory, HasUuid;

    protected $fillable = [
        'tenant_id',
        'name',
        'type', // fish, chicken
        'start_date',
        'estimated_harvest_date',
        'status', // active, harvested, closed
        'total_initial_stock',
        'notes',
    ];

    protected $casts = [
        'start_date' => 'date',
        'estimated_harvest_date' => 'date',
        'total_initial_stock' => 'integer',
    ];

    protected static function booted()
    {
        static::addGlobalScope(new TenantScope);
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function stockEntries()
    {
        return $this->hasMany(StockEntry::class);
    }

    public function feedLogs()
    {
        return $this->hasMany(FeedLog::class);
    }

    public function healthLogs()
    {
        return $this->hasMany(HealthLog::class);
    }

    public function mortalityLogs()
    {
        return $this->hasMany(MortalityLog::class);
    }

    public function harvests()
    {
        return $this->hasMany(Harvest::class);
    }

    public function expenses()
    {
        return $this->hasMany(BudidayaExpense::class);
    }
}
