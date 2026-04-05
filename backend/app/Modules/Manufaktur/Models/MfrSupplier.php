<?php

namespace App\Modules\Manufaktur\Models;

use App\Core\Scopes\TenantScope;
use App\Core\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MfrSupplier extends Model
{
    use HasUuid, SoftDeletes;

    protected $table = 'mfr_suppliers';

    protected $fillable = [
        'tenant_id', 'name', 'phone', 'email', 'address', 'notes', 'is_active',
    ];

    protected $casts = ['is_active' => 'boolean'];

    protected static function booted(): void
    {
        static::addGlobalScope(new TenantScope());
    }

    public function rawMaterials(): HasMany
    {
        return $this->hasMany(MfrRawMaterial::class, 'supplier_id');
    }

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(MfrPurchaseOrder::class, 'supplier_id');
    }
}
