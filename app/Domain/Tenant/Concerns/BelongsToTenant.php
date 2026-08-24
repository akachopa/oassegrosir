<?php

declare(strict_types=1);

namespace App\Domain\Tenant\Concerns;

use App\Domain\Tenant\Models\Tenant;
use App\Domain\Tenant\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Semua model tenant-scoped wajib memakai trait ini agar
 * query otomatis terisolasi per tenant dan tenant_id terisi otomatis.
 */
trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope('tenant', function (Builder $builder): void {
            $context = app(TenantContext::class);

            if ($context->hasTenant()) {
                $builder->where($builder->qualifyColumn('tenant_id'), $context->tenantId());
            }
        });

        static::creating(function (Model $model): void {
            $context = app(TenantContext::class);

            if ($model->getAttribute('tenant_id') === null && $context->hasTenant()) {
                $model->setAttribute('tenant_id', $context->tenantId());
            }
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
