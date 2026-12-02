<?php

namespace App\Http\Controllers;

use App\Models\Developer;
use App\Models\User;
use Illuminate\Cache\Lock;
use Illuminate\Cache\Repository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use PragmaRX\Google2FAQRCode\Google2FA;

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

    private function verifyTotp(User|Developer $account, string $code, string $panel): bool
    {
        $secret = $account->getAppAuthenticationSecret();

        if (blank($secret)) {
            return false;
        }

        $key = 'password-management.totp.'.hash('sha256', $panel.':'.$account->getAuthIdentifier());
        $cache = Cache::store();
        $google2fa = app(Google2FA::class);

        $verify = function (?Lock $lock = null) use ($cache, $key, $google2fa, $secret, $code): bool {
            $lastAccepted = $cache->get($key);
            if (is_string($lastAccepted) && ctype_digit($lastAccepted)) {
                $lastAccepted = (int) $lastAccepted;
            }
            if (($lastAccepted !== null) && ! is_int($lastAccepted)) {
                return false;
            }

            $lastAccepted ??= $google2fa->getTimestamp() - 9;
            $timestamp = $google2fa->verifyKeyNewer($secret, $code, $lastAccepted, 8);

            if ($timestamp === false || (($lock !== null) && ! $lock->isOwnedByCurrentProcess())) {
                return false;
            }

            $current = $cache->get($key);
            if (is_string($current) && ctype_digit($current)) {
                $current = (int) $current;
            }
            if (($current !== null) && (! is_int($current) || $timestamp <= $current)) {
                return false;
            }

            $cache->forever($key, $timestamp);

            return true;
        };

        if (method_exists($cache, 'lock')) {
            return $cache->lock($key.'.lock', 10)->block(3, fn (): bool => $verify());
        }

        return $verify();
    }

    public function forgot(string $panel)
    {
        abort_unless(in_array($panel, ['admin', 'developer'], true), 404);

        return response()->view('auth.password-forgot', compact('panel'))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache')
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
            && $this->verifyTotp($account, $validated['code'], $panel);

        if (! $valid) {
            return back()->withErrors([
                'verification' => 'The details could not be verified. Check your email and authenticator code, then try again.',
            ])->withInput($request->only('email'));
        }

        $account->forceFill([
            'password' => Hash::make($validated['password']),
            'remember_token' => Str::random(60),
        ])->save();

        RateLimiter::clear($key);

        return redirect($panel === 'admin' ? url('/login') : url('/developer/login'))
            ->with('status', 'Password changed successfully. Please sign in with your new password.');
    }

    public function change(string $panel)
    {
        abort_unless(in_array($panel, ['admin', 'developer'], true), 404);
        $guard = $panel === 'admin' ? 'web' : 'developers';
        abort_unless(Auth::guard($guard)->check(), 403);

        return response()->view('auth.password-change', compact('panel'))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache')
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
            && $this->verifyTotp($account, $validated['code'], $panel);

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
