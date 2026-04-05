<?php

namespace App\Modules\Jasa\Models;

use App\Core\Scopes\TenantScope;
use App\Core\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class JasaServiceCategory extends Model
{
    use HasUuid, SoftDeletes;

    protected $table = 'jasa_service_categories';

    protected $fillable = [
        'tenant_id',
        'name',
        'slug',
        'description',
        'color',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope(new TenantScope());
    }

    public function services(): HasMany
    {
        return $this->hasMany(JasaService::class, 'category_id');
    }
}
