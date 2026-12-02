<?php

namespace App\Http\Controllers;

use App\Models\Developer;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Filament\Auth\MultiFactor\App\AppAuthentication;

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

    private function verifyTotp(User|Developer $account, string $code): bool
    {
        $secret = $account->getAppAuthenticationSecret();

        if (blank($secret)) {
            return false;
        }

        // Use Filament's own verifier so password-management attempts share
        // the same code-window and replay-protection cache as login MFA.
        return app(AppAuthentication::class)->verifyCode(
            $code,
            $secret,
            shouldPreventCodeReuse: true,
        );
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

        $normalizedEmail = mb_strtolower(trim($validated['email']));
        $emailKey = 'password-reset:'.$panel.':email:'.hash('sha256', $normalizedEmail);
        $ipKey = 'password-reset:'.$panel.':ip:'.hash('sha256', (string) $request->ip());

        abort_if(
            RateLimiter::tooManyAttempts($emailKey, 5) || RateLimiter::tooManyAttempts($ipKey, 15),
            429,
        );

        RateLimiter::hit($emailKey, 300);
        RateLimiter::hit($ipKey, 300);

        $account = $this->account($panel, $normalizedEmail);
        $valid = $account
            && $account->is_active
            && $this->verifyTotp($account, $validated['code']);

        if (! $valid) {
            return back()->withErrors([
                'verification' => 'The details could not be verified. Check your email and authenticator code, then try again.',
            ])->withInput($request->only('email'));
        }

        $account->forceFill([
            'password' => Hash::make($validated['password']),
            'remember_token' => Str::random(60),
        ])->save();

        RateLimiter::clear($emailKey);
        RateLimiter::clear($ipKey);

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
            && $this->verifyTotp($account, $validated['code']);

        if (! $valid) {
            return back()->withErrors([
                'verification' => 'Your current password or authenticator code is incorrect.',
            ]);
        }

        $account->forceFill([
            'password' => Hash::make($validated['password']),
            'remember_token' => Str::random(60),
        ])->save();

        // End this session too. AuthenticateSession will reject other sessions
        // because the stored password hash no longer matches the account.
        Auth::guard($guard)->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect($panel === 'admin' ? url('/login') : url('/developer/login'))
            ->with('status', 'Password changed successfully. Please sign in again.');
    }
}
