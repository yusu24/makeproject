<?php

namespace App\Modules\Budidaya\Models;

use App\Core\Models\User;
use App\Core\Models\Tenant;
use App\Core\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BudidayaStaff extends Model
{
    use HasUuid, SoftDeletes;

    protected $table = 'budidaya_staff';

    protected $fillable = [
        'tenant_id',
        'user_id',
        'role',
        'permissions',
    ];

    protected $casts = [
        'permissions' => 'array',
    ];

    /**
     * Get the user associated with the staff record.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the tenant associated with the staff record.
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
