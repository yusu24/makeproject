<?php

namespace App\Modules\Jasa\Models;

use App\Core\Scopes\TenantScope;
use App\Core\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class JasaExpense extends Model
{
    use HasUuid, SoftDeletes;

    protected $table = 'jasa_expenses';

    protected $fillable = [
        'tenant_id',
        'category',
        'description',
        'amount',
        'expense_date',
        'payment_method',
        'notes',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'expense_date' => 'date',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope(new TenantScope());
    }
}
