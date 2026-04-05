<?php

namespace App\Modules\Jasa\Models;

use App\Core\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JasaTransactionItem extends Model
{
    use HasUuid;

    protected $table = 'jasa_transaction_items';

    protected $fillable = [
        'transaction_id',
        'service_id',
        'description',
        'price',
        'quantity',
        'discount',
        'subtotal',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'discount' => 'decimal:2',
        'subtotal' => 'decimal:2',
    ];

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(JasaTransaction::class, 'transaction_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(JasaService::class, 'service_id');
    }
}
