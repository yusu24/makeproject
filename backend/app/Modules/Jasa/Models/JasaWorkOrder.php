<?php

namespace App\Modules\Jasa\Models;

use App\Core\Scopes\TenantScope;
use App\Core\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class JasaWorkOrder extends Model
{
    use HasUuid, SoftDeletes;

    protected $table = 'jasa_work_orders';

    protected $fillable = [
        'tenant_id',
        'transaction_id',
        'customer_id',
        'employee_id',
        'wo_number',
        'title',
        'description',
        'status',
        'progress_percent',
        'estimated_completion',
        'completed_at',
        'technician_notes',
        'photos',
    ];

    protected $casts = [
        'estimated_completion' => 'datetime',
        'completed_at' => 'datetime',
        'photos' => 'array',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope(new TenantScope());
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(JasaCustomer::class, 'customer_id');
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
