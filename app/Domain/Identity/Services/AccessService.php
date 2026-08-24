<?php

declare(strict_types=1);

namespace App\Domain\Identity\Services;

use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserScope;
use App\Domain\Tenant\Models\Outlet;
use Illuminate\Support\Collection;

/**
 * Sumber tunggal keputusan akses: permission (via role) dan scope organisasi.
 * Frontend hanya menyembunyikan menu; keputusan akhir selalu di sini.
 */
class AccessService
{
    /** @var array<string, array<int, string>> */
    protected array $permissionCache = [];

    /** @var array<string, Collection<int, string>> */
    protected array $outletCache = [];

    /**
     * Seluruh permission key milik user (gabungan semua role).
     *
     * @return array<int, string>
     */
    public function permissionsFor(User $user): array
    {
        if (! isset($this->permissionCache[$user->id])) {
            $this->permissionCache[$user->id] = $user->roles()
                ->with('permissions:id,key')
                ->get()
                ->flatMap(fn ($role) => $role->permissions->pluck('key'))
                ->unique()
                ->values()
                ->all();
        }

        return $this->permissionCache[$user->id];
    }

    public function can(User $user, string $permission): bool
    {
        if (! $user->isActive()) {
            return false;
        }

        if ($user->is_platform_admin) {
            return true;
        }

        return in_array($permission, $this->permissionsFor($user), true);
    }

    /**
     * Seluruh outlet id yang dapat diakses user berdasarkan scope-nya.
     *
     * @return Collection<int, string>
     */
    public function accessibleOutletIds(User $user): Collection
    {
        if (isset($this->outletCache[$user->id])) {
            return $this->outletCache[$user->id];
        }

        if ($user->is_platform_admin) {
            return $this->outletCache[$user->id] = Outlet::query()->pluck('id');
        }

        $scopes = $user->scopes()->get()->groupBy('scope_type');

        $query = Outlet::query()->where(function ($q) use ($scopes): void {
            $q->whereRaw('1 = 0');

            if ($companyIds = $scopes->get(UserScope::TYPE_COMPANY)?->pluck('scope_id')) {
                $q->orWhereIn('company_id', $companyIds);
            }

            if ($brandIds = $scopes->get(UserScope::TYPE_BRAND)?->pluck('scope_id')) {
                $q->orWhereIn('brand_id', $brandIds);
            }

            if ($regionIds = $scopes->get(UserScope::TYPE_REGION)?->pluck('scope_id')) {
                $q->orWhereIn('region_id', $regionIds);
            }

            if ($outletIds = $scopes->get(UserScope::TYPE_OUTLET)?->pluck('scope_id')) {
                $q->orWhereIn('id', $outletIds);
            }
        });

        return $this->outletCache[$user->id] = $query->pluck('id');
    }

    public function canAccessOutlet(User $user, Outlet|string $outlet): bool
    {
        $outletId = $outlet instanceof Outlet ? $outlet->id : $outlet;

        return $this->accessibleOutletIds($user)->contains($outletId);
    }

    public function canAccessCompany(User $user, string $companyId): bool
    {
        if ($user->is_platform_admin) {
            return true;
        }

        if ($user->scopes()->where('scope_type', UserScope::TYPE_COMPANY)->where('scope_id', $companyId)->exists()) {
            return true;
        }

        return Outlet::query()
            ->where('company_id', $companyId)
            ->whereIn('id', $this->accessibleOutletIds($user))
            ->exists();
    }

    public function flush(): void
    {
        $this->permissionCache = [];
        $this->outletCache = [];
    }
}
