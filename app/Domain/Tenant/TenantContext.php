<?php

declare(strict_types=1);

namespace App\Domain\Tenant;

use App\Domain\Tenant\Models\Company;
use App\Domain\Tenant\Models\Outlet;
use App\Domain\Tenant\Models\Tenant;

/**
 * Menyimpan konteks tenant/company/outlet aktif untuk satu request.
 * Menjadi sumber tunggal bagi global scope tenant dan pengisian tenant_id otomatis.
 */
class TenantContext
{
    protected ?Tenant $tenant = null;

    protected ?Company $company = null;

    protected ?Outlet $outlet = null;

    public function setTenant(?Tenant $tenant): void
    {
        $this->tenant = $tenant;
    }

    public function setCompany(?Company $company): void
    {
        $this->company = $company;
    }

    public function setOutlet(?Outlet $outlet): void
    {
        $this->outlet = $outlet;
    }

    public function tenant(): ?Tenant
    {
        return $this->tenant;
    }

    public function company(): ?Company
    {
        return $this->company;
    }

    public function outlet(): ?Outlet
    {
        return $this->outlet;
    }

    public function tenantId(): ?string
    {
        return $this->tenant?->id;
    }

    public function hasTenant(): bool
    {
        return $this->tenant !== null;
    }

    public function clear(): void
    {
        $this->tenant = null;
        $this->company = null;
        $this->outlet = null;
    }
}
