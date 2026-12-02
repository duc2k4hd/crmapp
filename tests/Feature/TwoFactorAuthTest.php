<?php

namespace Tests\Feature;

use App\Domains\Auth\Services\TotpService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TwoFactorAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_enable_2fa_and_must_verify_on_next_login(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@crmapp.id.vn',
            'password' => Hash::make('Admin@123456'),
        ]);

        $this->actingAs($user)
            ->withSession(['two_factor_passed' => true])
            ->post('/security/two-factor/prepare')
            ->assertSessionHas('two_factor_pending_secret');

        $secret = (string) session('two_factor_pending_secret');
        $totp = app(TotpService::class);
        $validCode = $totp->calculateCode($secret, (int) floor(time() / 30));

        $this->actingAs($user)
            ->withSession(['two_factor_passed' => true, 'two_factor_pending_secret' => $secret])
            ->post('/security/two-factor/enable', ['code' => $validCode])
            ->assertRedirect();

        $user->refresh();
        $this->assertTrue($user->hasTwoFactorEnabled());
        $this->assertCount(8, $user->two_factor_recovery_codes);

        // Logout and login again -> redirected to challenge
        $this->post('/logout');

        $this->post('/login', [
            'email' => 'admin@crmapp.id.vn',
            'password' => 'Admin@123456',
        ])->assertRedirect('/two-factor-challenge');

        $this->get('/dashboard')->assertRedirect('/two-factor-challenge');

        // Verify with recovery code and ensure it cannot be reused
        $recoveryCode = $user->two_factor_recovery_codes[0];
        $this->post('/two-factor-challenge', [
            'recovery_code' => $recoveryCode,
        ])->assertRedirect('/dashboard');

        $this->get('/dashboard')->assertOk();

        $user->refresh();
        $this->assertCount(7, $user->two_factor_recovery_codes);
        $this->assertNotContains($recoveryCode, $user->two_factor_recovery_codes);
    }

    public function test_user_can_change_password_and_disable_2fa(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('OldPassword1'),
            'two_factor_secret' => 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP',
            'two_factor_recovery_codes' => ['AAAAA-BBBBB'],
            'two_factor_confirmed_at' => now(),
        ]);

        $this->actingAs($user)
            ->withSession(['two_factor_passed' => true])
            ->put('/security/password', [
                'current_password' => 'OldPassword1',
                'password' => 'NewPassword1',
                'password_confirmation' => 'NewPassword1',
            ])
            ->assertRedirect();

        $user->refresh();
        $this->assertTrue(Hash::check('NewPassword1', $user->password));

        $this->actingAs($user)
            ->withSession(['two_factor_passed' => true])
            ->delete('/security/two-factor', [
                'current_password' => 'NewPassword1',
            ])
            ->assertRedirect();

        $user->refresh();
        $this->assertFalse($user->hasTwoFactorEnabled());
    }
}
