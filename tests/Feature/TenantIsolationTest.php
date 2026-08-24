<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenantUsers;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use CreatesTenantUsers;
    use RefreshDatabase;

    public function test_user_tidak_melihat_data_tenant_lain(): void
    {
        $this->seedAccess();

        $tenantA = $this->createTenantSetup();
        $tenantB = $this->createTenantSetup();

        $ownerA = $this->createUserWithRole($tenantA['tenant'], 'owner', 'company', $tenantA['company']->id);
        $ownerB = $this->createUserWithRole($tenantB['tenant'], 'owner', 'company', $tenantB['company']->id);

        $response = $this->actingAs($ownerA)->get('/settings/users');

        $response->assertOk();
        $response->assertInertia(
            fn ($page) => $page
                ->component('Settings/Users/Index')
                ->where('users.total', 1)
                ->where('users.data.0.email', $ownerA->email),
        );
    }

    public function test_user_tidak_dapat_mengakses_resource_tenant_lain_via_url(): void
    {
        $this->seedAccess();

        $tenantA = $this->createTenantSetup();
        $tenantB = $this->createTenantSetup();

        $ownerA = $this->createUserWithRole($tenantA['tenant'], 'owner', 'company', $tenantA['company']->id);
        $ownerB = $this->createUserWithRole($tenantB['tenant'], 'owner', 'company', $tenantB['company']->id);

        // Edit user milik tenant lain harus 404 (bukan 403, agar id tidak bocor).
        $this->actingAs($ownerA)
            ->get("/settings/users/{$ownerB->id}/edit")
            ->assertNotFound();

        // Outlet milik tenant lain juga tidak boleh tersentuh.
        $this->actingAs($ownerA)
            ->put("/settings/outlets/{$tenantB['outlet']->id}", [
                'brand_id' => $tenantB['brand']->id,
                'name' => 'Disusupi',
                'code' => 'HACK01',
                'status' => 'active',
            ])
            ->assertNotFound();
    }

    public function test_outlet_switch_lintas_tenant_ditolak(): void
    {
        $this->seedAccess();

        $tenantA = $this->createTenantSetup();
        $tenantB = $this->createTenantSetup();

        $ownerA = $this->createUserWithRole($tenantA['tenant'], 'owner', 'company', $tenantA['company']->id);

        $this->actingAs($ownerA)
            ->post('/context/outlet', ['outlet_id' => $tenantB['outlet']->id])
            ->assertForbidden();
    }
}
