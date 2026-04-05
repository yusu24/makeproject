<?php

namespace App\Modules\Jasa\Models;

use App\Core\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JasaBookingItem extends Model
{
    use HasUuid;

    protected $table = 'jasa_booking_items';

    protected $fillable = [
        'booking_id',
        'service_id',
        'service_name',
        'price',
        'quantity',
        'subtotal',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'subtotal' => 'decimal:2',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(JasaBooking::class, 'booking_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(JasaService::class, 'service_id');
    }
}
