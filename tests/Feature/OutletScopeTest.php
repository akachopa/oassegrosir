<?php

namespace Tests\Feature;

use App\Domain\Identity\Services\AccessService;
use App\Domain\Tenant\Models\Outlet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenantUsers;
use Tests\TestCase;

class OutletScopeTest extends TestCase
{
    use CreatesTenantUsers;
    use RefreshDatabase;

    public function test_scope_outlet_membatasi_akses_outlet(): void
    {
        $this->seedAccess();
        $setup = $this->createTenantSetup();

        $outletLain = Outlet::factory()->create(['brand_id' => $setup['brand']->id]);

        $manager = $this->createUserWithRole($setup['tenant'], 'outlet_manager', 'outlet', $setup['outlet']->id);

        $access = app(AccessService::class);

        $this->assertTrue($access->canAccessOutlet($manager, $setup['outlet']));
        $this->assertFalse($access->canAccessOutlet($manager, $outletLain));
    }

    public function test_scope_company_mencakup_semua_outlet(): void
    {
        $this->seedAccess();
        $setup = $this->createTenantSetup();

        $outletLain = Outlet::factory()->create(['brand_id' => $setup['brand']->id]);

        $owner = $this->createUserWithRole($setup['tenant'], 'owner', 'company', $setup['company']->id);

        $access = app(AccessService::class);

        $this->assertTrue($access->canAccessOutlet($owner, $setup['outlet']));
        $this->assertTrue($access->canAccessOutlet($owner, $outletLain));
    }

    public function test_switch_outlet_di_luar_scope_ditolak(): void
    {
        $this->seedAccess();
        $setup = $this->createTenantSetup();

        $outletLain = Outlet::factory()->create(['brand_id' => $setup['brand']->id]);

        $manager = $this->createUserWithRole($setup['tenant'], 'outlet_manager', 'outlet', $setup['outlet']->id);

        $this->actingAs($manager)
            ->post('/context/outlet', ['outlet_id' => $outletLain->id])
            ->assertForbidden();

        $this->actingAs($manager)
            ->post('/context/outlet', ['outlet_id' => $setup['outlet']->id])
            ->assertRedirect();
    }
}
