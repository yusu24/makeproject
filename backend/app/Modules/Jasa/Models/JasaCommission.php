<?php

namespace App\Modules\Jasa\Models;

use App\Core\Scopes\TenantScope;
use App\Core\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JasaCommission extends Model
{
    use HasUuid;

    protected $table = 'jasa_commissions';

    protected $fillable = [
        'tenant_id',
        'employee_id',
        'transaction_id',
        'transaction_amount',
        'commission_percent',
        'commission_amount',
        'status',
        'period_month',
    ];

    protected $casts = [
        'transaction_amount' => 'decimal:2',
        'commission_percent' => 'decimal:2',
        'commission_amount' => 'decimal:2',
        'period_month' => 'date',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope(new TenantScope());
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(JasaEmployee::class, 'employee_id');
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(JasaTransaction::class, 'transaction_id');
    }
}
