<?php

namespace App\Modules\Retail\Models;

use App\Core\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SaleReturnItem extends Model
{
    use HasUuid;
    protected $table = 'retail_sale_return_items';

    protected $fillable = [
        'sale_return_id',
        'product_id',
        'quantity',
        'price',
        'subtotal',
    ];

    public function saleReturn(): BelongsTo
    {
        return $this->belongsTo(SaleReturn::class, 'sale_return_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
}
