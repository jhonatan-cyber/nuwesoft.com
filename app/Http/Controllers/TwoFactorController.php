<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Inertia\Inertia;

class TwoFactorController extends Controller
{
    /**
     * Show 2FA settings page.
     */
    public function show(Request $request)
    {
        $user = $request->user();

        return Inertia::render('Profile/TwoFactor', [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'has_two_factor' => $user->hasTwoFactorAuthentication(),
                'recovery_codes_remaining' => $user->two_factor_recovery_codes
                    ? count(json_decode($user->two_factor_recovery_codes, true))
                    : 0,
            ],
        ]);
    }

    /**
     * Generate a new 2FA secret and show QR code for the user to scan.
     */
    public function generate(Request $request)
    {
        $user = $request->user();
        $secret = $user->generateTwoFactorSecret();

        // Store temporarily in session (not confirmed yet)
        session(['two_factor_secret' => $secret]);

        $qrCodeUrl = $user->getTwoFactorQrCodeUrl($secret);

        return inertia('Profile/TwoFactorSetup', [
            'user' => [
                'name' => $user->name,
                'email' => $user->email,
            ],
            'qrCode' => $qrCodeUrl,
            'secret' => $secret,
        ]);
    }

    /**
     * Confirm and enable 2FA by verifying the first code.
     */
    public function confirm(Request $request)
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'size:6'],
        ]);

        $user = $request->user();
        $secret = session('two_factor_secret');

        if (!$secret) {
            return back()->withErrors(['code' => 'No pending 2FA setup. Please start over.']);
        }

        $google2fa = app(\PragmaRX\Google2FA\Google2FA::class);

        if (!$google2fa->verifyKey($secret, $validated['code'])) {
            return back()->withErrors(['code' => 'Invalid verification code. Please try again.']);
        }

        // Generate recovery codes
        $recoveryCodes = $user->generateRecoveryCodes();

        // Save everything
        $user->two_factor_secret = $secret;
        $user->two_factor_recovery_codes = json_encode($recoveryCodes);
        $user->two_factor_confirmed_at = now();
        $user->save();

        // Clear session
        session()->forget('two_factor_secret');

        return inertia('Profile/TwoFactorRecoveryCodes', [
            'recovery_codes' => $recoveryCodes,
        ]);
    }

    /**
     * Disable 2FA (requires current password).
     */
    public function destroy(Request $request)
    {
        $validated = $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        $user->two_factor_secret = null;
        $user->two_factor_recovery_codes = null;
        $user->two_factor_confirmed_at = null;
        $user->save();

        return back()->with('success', 'Two-factor authentication has been disabled.');
    }

    /**
     * Generate new recovery codes (invalidates old ones).
     */
    public function regenerateRecoveryCodes(Request $request)
    {
        $user = $request->user();

        if (!$user->hasTwoFactorAuthentication()) {
            return back()->withErrors(['error' => 'Two-factor authentication is not enabled.']);
        }

        $recoveryCodes = $user->generateRecoveryCodes();
        $user->two_factor_recovery_codes = json_encode($recoveryCodes);
        $user->save();

        return inertia('Profile/TwoFactorRecoveryCodes', [
            'recovery_codes' => $recoveryCodes,
        ]);
    }
}
