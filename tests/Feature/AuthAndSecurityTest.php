<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_registration_is_disabled(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', ['email' => 'attacker@example.com'])->assertNotFound();
    }

    public function test_guests_cannot_access_protected_crm_routes(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/settings')->assertRedirect('/login');
        $this->get('/audit-logs')->assertRedirect('/login');
        $this->get('/security')->assertRedirect('/login');
        $this->get('/notifications')->assertRedirect('/login');
        $this->get('/files/protected/contracts/secret.pdf')->assertRedirect('/login');
        $this->getJson('/api/v1/search?q=admin')->assertUnauthorized();
    }

    public function test_active_admin_can_login_and_security_headers_are_present(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@crmapp.id.vn',
            'password' => Hash::make('Admin@123456'),
        ]);

        $response = $this->post('/login', [
            'email' => 'admin@crmapp.id.vn',
            'password' => 'Admin@123456',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);

        $dashboard = $this->get('/dashboard');
        $dashboard->assertOk();
        $dashboard->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $dashboard->assertHeader('X-Content-Type-Options', 'nosniff');
        $dashboard->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $dashboard->assertSee('Tổng Quan Kinh Doanh');

        $this->assertDatabaseHas(AuditLog::class, [
            'action' => 'auth.login',
            'actor_id' => $user->id,
        ]);
    }

    public function test_inactive_user_cannot_login_or_stay_authenticated(): void
    {
        $user = User::factory()->inactive()->create([
            'email' => 'locked@crmapp.id.vn',
            'password' => Hash::make('Secret@12345'),
        ]);

        $this->post('/login', [
            'email' => 'locked@crmapp.id.vn',
            'password' => 'Secret@12345',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();

        $this->actingAs($user)->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_login_is_rate_limited_after_too_many_failed_attempts(): void
    {
        User::factory()->create([
            'email' => 'admin@crmapp.id.vn',
            'password' => Hash::make('Admin@123456'),
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => 'admin@crmapp.id.vn',
                'password' => 'WrongPassword',
            ])->assertSessionHasErrors('email');
        }

        $response = $this->post('/login', [
            'email' => 'admin@crmapp.id.vn',
            'password' => 'WrongPassword',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString('quá nhiều lần', session('errors')->first('email'));
    }
}
