<?php

namespace App\Modules\Retail\Models;

use App\Core\Scopes\TenantScope;
use App\Core\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Payment extends Model
{
    use HasUuid, SoftDeletes;
    protected $table = 'retail_payments';

    protected $fillable = [
        'tenant_id',
        'paymentable_type',
        'paymentable_id',
        'amount',
        'payment_method',
        'date',
        'notes',
    ];

    protected $casts = [
        'amount' => 'float',
        'date' => 'date',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope(new TenantScope());
    }

    public function paymentable(): MorphTo
    {
        return $this->morphTo();
    }
}
