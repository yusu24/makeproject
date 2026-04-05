<?php

namespace App\Core\Models;

use App\Core\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;

class SubscriptionPlan extends Model
{
    use HasUuid;

    protected $fillable = [
        'name',
        'duration_days',
        'price',
        'max_staff',
        'features_json',
    ];

    protected $casts = [
        'features_json' => 'array',
        'price' => 'decimal:2',
    ];

    public function tenants()
    {
        return $this->hasMany(Tenant::class);
    }
}
