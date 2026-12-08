<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TwoFactorAuthTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create([
            'email_verified_at' => now(),
        ]);
    }

    // ── Settings Page ──

    public function test_2fa_settings_page_requires_auth(): void
    {
        $this->get(route('two-factor.settings'))
            ->assertStatus(302);
    }

    public function test_2fa_settings_page_shows_disabled_state(): void
    {
        $this->actingAs($this->user)
            ->get(route('two-factor.settings'))
            ->assertStatus(200);
    }

    // ── Generate Secret ──

    public function test_generate_secret_creates_qr_code_url(): void
    {
        $this->actingAs($this->user)
            ->post(route('two-factor.generate'))
            ->assertStatus(200);

        $this->assertDatabaseHas('users', [
            'id' => $this->user->id,
        ]);

        // Secret should be stored in session
        $this->assertNotEmpty(session('two_factor_secret'));
    }

    // ── Confirm 2FA ──

    public function test_confirm_requires_6_digit_code(): void
    {
        $this->actingAs($this->user)
            ->post(route('two-factor.confirm'), ['code' => '123'])
            ->assertSessionHasErrors('code');
    }

    public function test_confirm_without_pending_setup_fails(): void
    {
        $this->actingAs($this->user)
            ->post(route('two-factor.confirm'), ['code' => '123456'])
            ->assertSessionHasErrors('code');
    }

    public function test_confirm_with_valid_code_enables_2fa(): void
    {
        $google2fa = app(\PragmaRX\Google2FA\Google2FA::class);
        $secret = $google2fa->generateSecretKey();

        $this->actingAs($this->user);
        session(['two_factor_secret' => $secret]);

        $code = $google2fa->getCurrentOtp($secret);

        $this->post(route('two-factor.confirm'), ['code' => $code]);

        $this->user->refresh();
        $this->assertNotNull($this->user->two_factor_secret);
        $this->assertNotNull($this->user->two_factor_confirmed_at);
        $this->assertNotNull($this->user->two_factor_recovery_codes);
    }

    public function test_confirm_with_invalid_code_fails(): void
    {
        $google2fa = app(\PragmaRX\Google2FA\Google2FA::class);
        $secret = $google2fa->generateSecretKey();

        $this->actingAs($this->user);
        session(['two_factor_secret' => $secret]);

        $this->post(route('two-factor.confirm'), ['code' => '000000'])
            ->assertSessionHasErrors('code');
    }

    // ── Disable 2FA ──

    public function test_disable_2fa_requires_password(): void
    {
        $this->actingAs($this->user)
            ->delete(route('two-factor.destroy'))
            ->assertSessionHasErrors('password');
    }

    public function test_disable_2fa_clears_fields(): void
    {
        $this->user->two_factor_secret = 'SECRET';
        $this->user->two_factor_recovery_codes = json_encode(['CODE1', 'CODE2']);
        $this->user->two_factor_confirmed_at = now();
        $this->user->save();

        $this->actingAs($this->user)
            ->delete(route('two-factor.destroy'), ['password' => 'password']);

        $this->user->refresh();
        $this->assertNull($this->user->two_factor_secret);
        $this->assertNull($this->user->two_factor_recovery_codes);
        $this->assertNull($this->user->two_factor_confirmed_at);
    }

    // ── Recovery Codes ──

    public function test_regenerate_recovery_codes_without_2fa_fails(): void
    {
        $this->actingAs($this->user)
            ->post(route('two-factor.recovery-codes'))
            ->assertSessionHasErrors('error');
    }

    public function test_regenerate_recovery_codes_with_2fa_works(): void
    {
        $this->user->two_factor_secret = 'SECRET';
        $this->user->two_factor_recovery_codes = json_encode(['OLD_CODE']);
        $this->user->two_factor_confirmed_at = now();
        $this->user->save();

        $this->actingAs($this->user)
            ->post(route('two-factor.recovery-codes'))
            ->assertStatus(200);

        $this->user->refresh();
        $codes = json_decode($this->user->two_factor_recovery_codes, true);
        $this->assertNotContains('OLD_CODE', $codes);
        $this->assertCount(8, $codes);
    }

    // ── Login Flow with 2FA ──

    public function test_login_with_2fa_redirects_to_challenge(): void
    {
        $this->user->two_factor_secret = 'SECRET';
        $this->user->two_factor_recovery_codes = json_encode(['CODE1']);
        $this->user->two_factor_confirmed_at = now();
        $this->user->save();

        $this->post(route('login'), [
            'email' => $this->user->email,
            'password' => 'password',
        ])->assertRedirect(route('two-factor.show'));

        $this->assertEquals($this->user->id, session('login.id'));
    }

    public function test_login_without_2fa_completes_normally(): void
    {
        $this->post(route('login'), [
            'email' => $this->user->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertNull(session('login.id'));
    }

    // ── Challenge Page ──

    public function test_challenge_page_redirects_without_pending_login(): void
    {
        $this->get(route('two-factor.show'))
            ->assertRedirect(route('login'));
    }

    public function test_challenge_page_shows_with_pending_login(): void
    {
        $this->session(['login.id' => $this->user->id]);

        $this->get(route('two-factor.show'))
            ->assertStatus(200);
    }

    // ── Challenge Verification ──

    public function test_verify_challenge_with_valid_totp_completes_login(): void
    {
        $google2fa = app(\PragmaRX\Google2FA\Google2FA::class);
        $secret = $google2fa->generateSecretKey();

        $this->user->two_factor_secret = $secret;
        $this->user->two_factor_recovery_codes = json_encode([]);
        $this->user->two_factor_confirmed_at = now();
        $this->user->save();

        $code = $google2fa->getCurrentOtp($secret);

        $this->session(['login.id' => $this->user->id]);

        $this->post(route('two-factor.verify'), ['code' => $code])
            ->assertRedirect(route('dashboard'));

        $this->assertNull(session('login.id'));
    }

    public function test_verify_challenge_with_invalid_code_fails(): void
    {
        $google2fa = app(\PragmaRX\Google2FA\Google2FA::class);
        $secret = $google2fa->generateSecretKey();

        $this->user->two_factor_secret = $secret;
        $this->user->two_factor_recovery_codes = json_encode([]);
        $this->user->two_factor_confirmed_at = now();
        $this->user->save();

        $this->session(['login.id' => $this->user->id]);

        $this->post(route('two-factor.verify'), ['code' => '000000'])
            ->assertSessionHasErrors('code');
    }

    public function test_verify_challenge_with_valid_recovery_code_completes_login(): void
    {
        $google2fa = app(\PragmaRX\Google2FA\Google2FA::class);
        $this->user->two_factor_secret = $google2fa->generateSecretKey();
        $this->user->two_factor_recovery_codes = json_encode(['ABCD1234', 'EFGH5678']);
        $this->user->two_factor_confirmed_at = now();
        $this->user->save();

        $this->session(['login.id' => $this->user->id]);

        $this->post(route('two-factor.verify'), ['code' => 'ABCD1234'])
            ->assertRedirect(route('dashboard'));

        $this->user->refresh();
        $codes = json_decode($this->user->two_factor_recovery_codes, true);
        $this->assertNotContains('ABCD1234', $codes);
        $this->assertCount(1, $codes);
    }

    public function test_verify_challenge_without_pending_login_redirects(): void
    {
        $this->post(route('two-factor.verify'), ['code' => '123456'])
            ->assertRedirect(route('login'));
    }

    // ── User Model Helpers ──

    public function test_user_has_two_factor_false_by_default(): void
    {
        $this->assertFalse($this->user->hasTwoFactorAuthentication());
    }

    public function test_user_has_two_factor_true_when_enabled(): void
    {
        $this->user->two_factor_secret = 'SECRET';
        $this->user->two_factor_confirmed_at = now();
        $this->user->save();

        $this->assertTrue($this->user->hasTwoFactorAuthentication());
    }

    public function test_user_generates_8_recovery_codes(): void
    {
        $codes = $this->user->generateRecoveryCodes();
        $this->assertCount(8, $codes);
        foreach ($codes as $code) {
            $this->assertMatchesRegularExpression('/^[0-9A-F]{8}$/', $code);
        }
    }

    public function test_user_use_recovery_code_consumes_code(): void
    {
        $this->user->two_factor_recovery_codes = json_encode(['AAA11111', 'BBB22222']);
        $this->user->save();

        $this->assertTrue($this->user->useRecoveryCode('AAA11111'));

        $this->user->refresh();
        $codes = json_decode($this->user->two_factor_recovery_codes, true);
        $this->assertNotContains('AAA11111', $codes);
        $this->assertContains('BBB22222', $codes);
    }

    public function test_user_use_recovery_code_rejects_invalid(): void
    {
        $this->user->two_factor_recovery_codes = json_encode(['AAA11111']);
        $this->user->save();

        $this->assertFalse($this->user->useRecoveryCode('XXXX0000'));
    }
}
