<?php

namespace Tests\Feature;

use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenantUsers;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use CreatesTenantUsers;
    use RefreshDatabase;

    public function test_owner_dapat_membuat_pengguna_dengan_role_dan_scope(): void
    {
        $this->seedAccess();
        $setup = $this->createTenantSetup();
        $owner = $this->createUserWithRole($setup['tenant'], 'owner', 'company', $setup['company']->id);

        $cashierRole = Role::query()->whereNull('tenant_id')->where('slug', 'cashier')->firstOrFail();

        $response = $this->actingAs($owner)->post('/settings/users', [
            'name' => 'Kasir Baru',
            'email' => 'kasir@contoh.test',
            'password' => 'rahasia-123',
            'pin' => '1234',
            'status' => 'active',
            'role_ids' => [$cashierRole->id],
            'scope_type' => 'outlet',
            'outlet_ids' => [$setup['outlet']->id],
        ]);

        $response->assertRedirect('/settings/users');

        $user = User::withoutGlobalScopes()->where('email', 'kasir@contoh.test')->firstOrFail();

        // tenant_id terisi otomatis dari konteks — bukan dari input client.
        $this->assertSame($setup['tenant']->id, $user->tenant_id);
        $this->assertNotNull($user->pin_hash);
        $this->assertTrue($user->roles->contains('slug', 'cashier'));

        $this->assertDatabaseHas('user_scopes', [
            'user_id' => $user->id,
            'scope_type' => 'outlet',
            'scope_id' => $setup['outlet']->id,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'settings.users.created',
            'entity_id' => $user->id,
            'user_id' => $owner->id,
        ]);
    }

    public function test_nonaktifkan_pengguna_tercatat_di_audit(): void
    {
        $this->seedAccess();
        $setup = $this->createTenantSetup();
        $owner = $this->createUserWithRole($setup['tenant'], 'owner', 'company', $setup['company']->id);
        $cashier = $this->createUserWithRole($setup['tenant'], 'cashier', 'outlet', $setup['outlet']->id);

        $this->actingAs($owner)
            ->delete("/settings/users/{$cashier->id}")
            ->assertRedirect();

        $this->assertSoftDeleted('users', ['id' => $cashier->id]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'settings.users.deactivated',
            'entity_id' => $cashier->id,
        ]);
    }

    public function test_pengguna_tidak_dapat_menonaktifkan_diri_sendiri(): void
    {
        $this->seedAccess();
        $setup = $this->createTenantSetup();
        $owner = $this->createUserWithRole($setup['tenant'], 'owner', 'company', $setup['company']->id);

        $this->actingAs($owner)->delete("/settings/users/{$owner->id}");

        $this->assertNotSoftDeleted('users', ['id' => $owner->id]);
    }
}
