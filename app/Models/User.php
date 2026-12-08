<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

#[Fillable(['name', 'email', 'password', 'is_admin'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasUlids;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
        ];
    }

    /**
     * Check if user has 2FA enabled and confirmed.
     */
    public function hasTwoFactorAuthentication(): bool
    {
        return !empty($this->two_factor_secret) && !empty($this->two_factor_confirmed_at);
    }

    /**
     * Get the Google2FA instance.
     */
    public function getGoogle2Fa(): \PragmaRX\Google2FA\Google2FA
    {
        return app(\PragmaRX\Google2FA\Google2FA::class);
    }

    /**
     * Generate a new 2FA secret for the user.
     */
    public function generateTwoFactorSecret(): string
    {
        return $this->getGoogle2Fa()->generateSecretKey();
    }

    /**
     * Get the otpauth URL for QR code generation.
     * The frontend or a QR code library can render this URL.
     */
    public function getTwoFactorQrCodeUrl(string $secret): string
    {
        return 'otpauth://totp/'
            . urlencode(config('app.name'))
            . ':' . urlencode($this->email)
            . '?secret=' . $secret
            . '&issuer=' . urlencode(config('app.name'))
            . '&algorithm=SHA1'
            . '&digits=6'
            . '&period=30';
    }

    /**
     * Verify a 2FA code.
     */
    public function verifyTwoFactorCode(string $code): bool
    {
        return $this->getGoogle2Fa()->verifyKey($this->two_factor_secret, $code);
    }

    /**
     * Generate recovery codes.
     */
    public function generateRecoveryCodes(): array
    {
        $codes = [];
        for ($i = 0; $i < 8; $i++) {
            $codes[] = strtoupper(bin2hex(random_bytes(4)));
        }
        return $codes;
    }

    /**
     * Use a recovery code.
     * @return bool true if the code was valid and consumed
     */
    public function useRecoveryCode(string $code): bool
    {
        $codes = json_decode($this->two_factor_recovery_codes ?? '[]', true);
        $code = strtoupper(trim($code));

        $index = array_search($code, $codes);
        if ($index === false) {
            return false;
        }

        unset($codes[$index]);
        $this->two_factor_recovery_codes = json_encode(array_values($codes));
        $this->save();

        return true;
    }
}
