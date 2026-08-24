<?php

declare(strict_types=1);

namespace App\Domain\Tenant\Models;

use App\Domain\Tenant\Concerns\BelongsToTenant;
use Database\Factories\BrandFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Brand extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<BrandFactory> */
    use HasFactory;

    use HasUuids;
    use SoftDeletes;

    protected static string $factory = BrandFactory::class;

    protected $fillable = [
        'tenant_id',
        'company_id',
        'name',
        'code',
        'description',
        'logo_path',
        'status',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function outlets(): HasMany
    {
        return $this->hasMany(Outlet::class);
    }
}
