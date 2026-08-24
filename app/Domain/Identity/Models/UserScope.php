<?php

declare(strict_types=1);

namespace App\Domain\Identity\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Scope akses user: company, brand, region, atau outlet.
 * User tanpa scope tidak dapat mengakses resource organisasi manapun.
 */
class UserScope extends Model
{
    use HasUuids;

    public const TYPE_COMPANY = 'company';

    public const TYPE_BRAND = 'brand';

    public const TYPE_REGION = 'region';

    public const TYPE_OUTLET = 'outlet';

    public const TYPES = [
        self::TYPE_COMPANY,
        self::TYPE_BRAND,
        self::TYPE_REGION,
        self::TYPE_OUTLET,
    ];

    protected $fillable = [
        'user_id',
        'scope_type',
        'scope_id',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
