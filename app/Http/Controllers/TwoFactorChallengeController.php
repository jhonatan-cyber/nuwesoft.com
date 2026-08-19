<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class TwoFactorChallengeController extends Controller
{
    /**
     * Show the 2FA verification form.
     */
    public function show()
    {
        // Only accessible if user is pending 2FA verification
        if (!session('login.id')) {
            return redirect()->route('login');
        }

        return Inertia::render('Auth/TwoFactorChallenge');
    }

    /**
     * Verify the 2FA code.
     */
    public function store(Request $request)
    {
        $request->validate([
            'code' => ['required', 'string'],
        ]);

        $userId = session('login.id');

        if (!$userId) {
            return redirect()->route('login');
        }

        $user = \App\Models\User::findOrFail($userId);
        $code = trim($request->input('code'));

        // Try TOTP code first
        $valid = $user->verifyTwoFactorCode($code);

        // If TOTP failed, try recovery code
        if (!$valid) {
            $valid = $user->useRecoveryCode($code);
        }

        if (!$valid) {
            throw ValidationException::withMessages([
                'code' => 'The provided code is invalid.',
            ]);
        }

        // Clear the pending login session data
        session()->forget('login.id');
        session()->forget('login.remember');

        // Complete the login
        Auth::login($user, session('login.remember', false));
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }
}
