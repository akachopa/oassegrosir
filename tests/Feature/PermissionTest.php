<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenantUsers;
use Tests\TestCase;

class PermissionTest extends TestCase
{
    use CreatesTenantUsers;
    use RefreshDatabase;

    public function test_role_tanpa_permission_ditolak_pada_halaman_settings(): void
    {
        $this->seedAccess();
        $setup = $this->createTenantSetup();

        $cashier = $this->createUserWithRole($setup['tenant'], 'cashier', 'outlet', $setup['outlet']->id);

        $this->actingAs($cashier)->get('/')->assertOk();
        $this->actingAs($cashier)->get('/settings/users')->assertForbidden();
        $this->actingAs($cashier)->get('/settings/roles')->assertForbidden();
        $this->actingAs($cashier)->get('/settings/audit')->assertForbidden();
    }

    public function test_owner_memiliki_semua_akses_foundation(): void
    {
        $this->seedAccess();
        $setup = $this->createTenantSetup();

        $owner = $this->createUserWithRole($setup['tenant'], 'owner', 'company', $setup['company']->id);

        foreach ([
            '/',
            '/settings/company',
            '/settings/users',
            '/settings/roles',
            '/settings/brands',
            '/settings/outlets',
            '/settings/audit',
        ] as $url) {
            $this->actingAs($owner)->get($url)->assertOk();
        }
    }

    public function test_view_only_tidak_boleh_manage(): void
    {
        $this->seedAccess();
        $setup = $this->createTenantSetup();

        // Auditor: hanya view + audit, tanpa manage.
        $auditor = $this->createUserWithRole($setup['tenant'], 'auditor', 'company', $setup['company']->id);

        $this->actingAs($auditor)->get('/settings/users')->assertOk();
        $this->actingAs($auditor)->get('/settings/users/create')->assertForbidden();
        $this->actingAs($auditor)
            ->post('/settings/brands', ['name' => 'X', 'code' => 'X1', 'status' => 'active'])
            ->assertForbidden();
    }
}
