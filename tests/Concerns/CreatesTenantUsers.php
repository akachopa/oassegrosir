<?php

namespace Tests\Concerns;

use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserScope;
use App\Domain\Tenant\Models\Brand;
use App\Domain\Tenant\Models\Company;
use App\Domain\Tenant\Models\Outlet;
use App\Domain\Tenant\Models\Tenant;
use Database\Seeders\AccessSeeder;

trait CreatesTenantUsers
{
    protected function seedAccess(): void
    {
        $this->seed(AccessSeeder::class);
    }

    /**
     * Buat tenant lengkap: company, brand, satu outlet.
     *
     * @return array{tenant: Tenant, company: Company, brand: Brand, outlet: Outlet}
     */
    protected function createTenantSetup(): array
    {
        $tenant = Tenant::factory()->create();
        $company = Company::factory()->create(['tenant_id' => $tenant->id]);
        $brand = Brand::factory()->create(['company_id' => $company->id]);
        $outlet = Outlet::factory()->create(['brand_id' => $brand->id]);

        return compact('tenant', 'company', 'brand', 'outlet');
    }

    protected function createUserWithRole(
        Tenant $tenant,
        string $roleSlug,
        string $scopeType,
        string $scopeId,
    ): User {
        $user = User::factory()->create(['tenant_id' => $tenant->id]);

        $role = Role::query()->whereNull('tenant_id')->where('slug', $roleSlug)->firstOrFail();
        $user->roles()->attach($role);

        UserScope::query()->create([
            'user_id' => $user->id,
            'scope_type' => $scopeType,
            'scope_id' => $scopeId,
        ]);

        return $user;
    }
}
