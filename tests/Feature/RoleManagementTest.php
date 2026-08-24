<?php

namespace Tests\Feature;

use App\Domain\Identity\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenantUsers;
use Tests\TestCase;

class RoleManagementTest extends TestCase
{
    use CreatesTenantUsers;
    use RefreshDatabase;

    public function test_owner_dapat_membuat_peran_custom(): void
    {
        $this->seedAccess();
        $setup = $this->createTenantSetup();
        $owner = $this->createUserWithRole($setup['tenant'], 'owner', 'company', $setup['company']->id);

        $response = $this->actingAs($owner)->post('/settings/roles', [
            'name' => 'Supervisor Gudang',
            'description' => 'Akses gudang terbatas',
            'permission_keys' => ['dashboard.view', 'settings.outlets.view'],
        ]);

        $response->assertRedirect('/settings/roles');

        $role = Role::query()
            ->where('tenant_id', $setup['tenant']->id)
            ->where('name', 'Supervisor Gudang')
            ->firstOrFail();

        $this->assertFalse($role->is_system);
        $this->assertEqualsCanonicalizing(
            ['dashboard.view', 'settings.outlets.view'],
            $role->permissions->pluck('key')->all(),
        );
    }

    public function test_peran_sistem_tidak_dapat_diubah(): void
    {
        $this->seedAccess();
        $setup = $this->createTenantSetup();
        $owner = $this->createUserWithRole($setup['tenant'], 'owner', 'company', $setup['company']->id);

        $systemRole = Role::query()->whereNull('tenant_id')->where('slug', 'cashier')->firstOrFail();

        $this->actingAs($owner)
            ->put("/settings/roles/{$systemRole->id}", [
                'name' => 'Diubah',
                'permission_keys' => ['dashboard.view'],
            ])
            ->assertForbidden();

        $this->actingAs($owner)
            ->delete("/settings/roles/{$systemRole->id}")
            ->assertForbidden();
    }

    public function test_peran_custom_tenant_lain_tidak_terlihat(): void
    {
        $this->seedAccess();

        $tenantA = $this->createTenantSetup();
        $tenantB = $this->createTenantSetup();

        $ownerA = $this->createUserWithRole($tenantA['tenant'], 'owner', 'company', $tenantA['company']->id);
        $ownerB = $this->createUserWithRole($tenantB['tenant'], 'owner', 'company', $tenantB['company']->id);

        $this->actingAs($ownerB)->post('/settings/roles', [
            'name' => 'Rahasia Tenant B',
            'permission_keys' => ['dashboard.view'],
        ]);

        $roleB = Role::query()
            ->where('tenant_id', $tenantB['tenant']->id)
            ->firstOrFail();

        $this->actingAs($ownerA)
            ->get("/settings/roles/{$roleB->id}/edit")
            ->assertNotFound();

        $response = $this->actingAs($ownerA)->get('/settings/roles');
        $response->assertInertia(
            fn ($page) => $page->missing('roles.15'), // 15 role sistem saja, tanpa role tenant B
        );
    }
}
