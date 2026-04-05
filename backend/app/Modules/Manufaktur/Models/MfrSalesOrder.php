<?php

namespace App\Modules\Manufaktur\Models;

use App\Core\Scopes\TenantScope;
use App\Core\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MfrSalesOrder extends Model
{
    use HasUuid, SoftDeletes;

    protected $table = 'mfr_sales_orders';

    protected $fillable = [
        'tenant_id', 'so_number', 'customer_name', 'customer_phone',
        'status', 'total_amount', 'total_hpp', 'order_date', 'delivery_date', 'notes',
    ];

    protected $casts = [
        'total_amount'  => 'float',
        'total_hpp'     => 'float',
        'order_date'    => 'date',
        'delivery_date' => 'date',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope(new TenantScope());
    }

    public function items(): HasMany
    {
        return $this->hasMany(MfrSalesOrderItem::class, 'sales_order_id');
    }

    public function getGrossProfitAttribute(): float
    {
        return $this->total_amount - $this->total_hpp;
    }
}
