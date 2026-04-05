<?php

namespace App\Modules\Category\Budidaya\Models;

use App\Core\Traits\HasUuid;
use App\Core\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Core\Models\Tenant;

class Sale extends Model
{
    use HasFactory, HasUuid;

    protected $fillable = [
        'tenant_id',
        'harvest_id',
        'buyer_name',
        'total_amount',
        'payment_status', // pending, paid, failed
        'payment_date',
    ];

    protected $casts = [
        'payment_date' => 'date',
        'total_amount' => 'decimal:2',
    ];

    protected static function booted()
    {
        static::addGlobalScope(new TenantScope);
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function harvest()
    {
        return $this->belongsTo(Harvest::class);
    }
}
