<?php

namespace App\Modules\Jasa\Models;

use App\Core\Scopes\TenantScope;
use App\Core\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class JasaService extends Model
{
    use HasUuid, SoftDeletes;

    protected $table = 'jasa_services';

    protected $fillable = [
        'tenant_id',
        'category_id',
        'name',
        'description',
        'price',
        'duration_minutes',
        'unit',
        'is_active',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope(new TenantScope());
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(JasaServiceCategory::class, 'category_id');
    }

    public function bookingItems(): HasMany
    {
        return $this->hasMany(JasaBookingItem::class, 'service_id');
    }

    public function transactionItems(): HasMany
    {
        return $this->hasMany(JasaTransactionItem::class, 'service_id');
    }
}
