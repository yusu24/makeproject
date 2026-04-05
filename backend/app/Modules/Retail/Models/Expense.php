<?php

namespace App\Modules\Retail\Models;

use App\Core\Models\Tenant;
use App\Core\Scopes\TenantScope;
use App\Core\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Expense extends Model
{
    use HasUuid, SoftDeletes;
    protected $table = 'retail_expenses';

    protected $fillable = [
        'tenant_id',
        'category',
        'amount',
        'date',
        'description',
        'payment_method',
    ];

    protected $casts = [
        'amount' => 'float',
        'date' => 'date',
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
