<?php

namespace App\Core\Models;

use App\Core\Traits\HasUuid;
use App\Core\Models\TenantUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tenant extends Model
{
    use HasUuid, SoftDeletes;

    protected $fillable = [
        'owner_id',
        'name',
        'category',
        'subscription_plan_id',
        'started_at',
        'expired_at',
        'status',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'expired_at' => 'datetime',
    ];

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'tenant_users')
                    ->using(TenantUser::class)
                    ->withPivot('role_in_tenant')
                    ->withTimestamps();
    }

    public function subscriptionPlan()
    {
        return $this->belongsTo(SubscriptionPlan::class);
    }
}
