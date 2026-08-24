<?php

declare(strict_types=1);

namespace App\Domain\Tenant\Models;

use App\Domain\Tenant\Concerns\BelongsToTenant;
use Database\Factories\OutletFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Outlet extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<OutletFactory> */
    use HasFactory;

    use HasUuids;
    use SoftDeletes;

    protected static string $factory = OutletFactory::class;

    protected $fillable = [
        'tenant_id',
        'company_id',
        'brand_id',
        'region_id',
        'name',
        'code',
        'address',
        'city',
        'phone',
        'timezone',
        'status',
        'settings',
    ];

    protected function casts(): array
    {
        return [
            'settings' => 'array',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    /**
     * Timezone efektif outlet (fallback ke timezone company).
     */
    public function effectiveTimezone(): string
    {
        return $this->timezone ?? $this->company?->timezone ?? config('app.timezone');
    }
}
