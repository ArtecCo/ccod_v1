<?php

namespace App\Http\Controllers;

use App\Models\Developer;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use PragmaRX\Google2FAQRCode\Google2FA;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class PasswordManagementController
{
    private function account(string $panel, string $email): User|Developer|null
    {
        return match ($panel) {
            'admin' => User::query()->whereRaw('LOWER(email) = ?', [mb_strtolower($email)])->first(),
            'developer' => Developer::query()->whereRaw('LOWER(email) = ?', [mb_strtolower($email)])->first(),
            default => null,
        };
    }

    public function forgot(string $panel)
    {
        abort_unless(in_array($panel, ['admin', 'developer'], true), 404);

        return response()->view('auth.password-forgot', compact('panel'))
            ->header('Cache-Control', 'no-store')
            ->header('X-Robots-Tag', 'noindex, nofollow, noarchive');
    }

    public function reset(Request $request, string $panel)
    {
        abort_unless(in_array($panel, ['admin', 'developer'], true), 404);

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'code' => ['required', 'digits:6'],
            'password' => ['required', 'confirmed', Password::min(12)],
        ]);

        $key = 'password-reset:'.$panel.':'.mb_strtolower($validated['email']).':'.$request->ip();
        abort_if(RateLimiter::tooManyAttempts($key, 5), 429);
        RateLimiter::hit($key, 300);
        $account = $this->account($panel, $validated['email']);
        $valid = $account
            && $account->is_active
            && filled($account->getAppAuthenticationSecret())
            && app(Google2FA::class)->verifyKey($account->getAppAuthenticationSecret(), $validated['code'], 8);
        if ($valid) {
            RateLimiter::clear($key);
        }

        if (! $valid) {
            return back()->withErrors([
                'verification' => 'The details could not be verified. Check your email and authenticator code, then try again.',
            ])->withInput($request->only('email'));
        }

        $account->forceFill([
            'password' => Hash::make($validated['password']),
            'remember_token' => Str::random(60),
        ])->save();

        Auth::guard($panel === 'admin' ? 'web' : 'developers')->logout();

        return redirect($panel === 'admin' ? url('/login') : url('/developer/login'))
            ->with('status', 'Password changed successfully. Please sign in with your new password.');
    }

    public function change(string $panel)
    {
        abort_unless(in_array($panel, ['admin', 'developer'], true), 404);
        $guard = $panel === 'admin' ? 'web' : 'developers';
        abort_unless(Auth::guard($guard)->check(), 403);

        return response()->view('auth.password-change', compact('panel'))
            ->header('Cache-Control', 'no-store')
            ->header('X-Robots-Tag', 'noindex, nofollow, noarchive');
    }

    public function update(Request $request, string $panel)
    {
        abort_unless(in_array($panel, ['admin', 'developer'], true), 404);
        $guard = $panel === 'admin' ? 'web' : 'developers';
        $account = Auth::guard($guard)->user();
        abort_unless($account instanceof User || $account instanceof Developer, 403);

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'code' => ['required', 'digits:6'],
            'password' => ['required', 'confirmed', Password::min(12)],
        ]);

        $valid = Hash::check($validated['current_password'], $account->getAuthPassword())
            && filled($account->getAppAuthenticationSecret())
            && app(Google2FA::class)->verifyKey($account->getAppAuthenticationSecret(), $validated['code'], 8);

        if (! $valid) {
            return back()->withErrors([
                'verification' => 'Your current password or authenticator code is incorrect.',
            ]);
        }

        $account->forceFill([
            'password' => Hash::make($validated['password']),
            'remember_token' => Str::random(60),
        ])->save();

        Auth::guard($guard)->logoutOtherDevices($validated['current_password']);
        $request->session()->regenerate();

        return back()->with('status', 'Password changed successfully.');
    }
}
