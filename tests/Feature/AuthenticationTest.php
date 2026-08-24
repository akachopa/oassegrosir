<?php

namespace Tests\Feature;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenantUsers;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use CreatesTenantUsers;
    use RefreshDatabase;

    public function test_halaman_login_dapat_diakses(): void
    {
        $this->get('/login')->assertOk();
    }

    public function test_user_dapat_login_dengan_kredensial_benar(): void
    {
        $this->seedAccess();
        $setup = $this->createTenantSetup();
        $user = $this->createUserWithRole($setup['tenant'], 'owner', 'company', $setup['company']->id);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect('/');
        $this->assertAuthenticatedAs($user);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => 'auth.login',
        ]);
    }

    public function test_login_gagal_dengan_password_salah(): void
    {
        $user = User::factory()->create();

        $response = $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'salah-password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_user_nonaktif_tidak_dapat_login(): void
    {
        $user = User::factory()->create(['status' => 'inactive']);

        $response = $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_user_dapat_logout(): void
    {
        $this->seedAccess();
        $setup = $this->createTenantSetup();
        $user = $this->createUserWithRole($setup['tenant'], 'owner', 'company', $setup['company']->id);

        $this->actingAs($user)->post('/logout')->assertRedirect('/login');

        $this->assertGuest();
        $this->assertSame(1, AuditLog::withoutGlobalScopes()->where('action', 'auth.logout')->count());
    }

    public function test_guest_diarahkan_ke_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }
}
