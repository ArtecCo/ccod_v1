<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserInvitation;
use App\Services\AuditLogger;
use App\Services\NotificationRuleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserInvitationRegistrationController
{
    public function show(string $token)
    {
        $invitation = $this->findInvitation($token);

        if ($invitation === null) {
            return response()->view('auth.invitation-unavailable', [], 200)->header('Cache-Control', 'no-store')->header('Referrer-Policy', 'no-referrer')->header('X-Robots-Tag', 'noindex, nofollow, noarchive');
        }

        if ($invitation->expires_at->isPast()) {
            $this->markExpired($invitation);

            return response()->view('auth.invitation-unavailable', [], 200)->header('Cache-Control', 'no-store')->header('Referrer-Policy', 'no-referrer')->header('X-Robots-Tag', 'noindex, nofollow, noarchive');
        }

        if ($invitation->redeemed_at !== null || $invitation->revoked_at !== null || $invitation->expired_at !== null) {
            return response()->view('auth.invitation-unavailable', [], 200)->header('Cache-Control', 'no-store')->header('Referrer-Policy', 'no-referrer')->header('X-Robots-Tag', 'noindex, nofollow, noarchive');
        }

        return response()->view('auth.invitation-register', [
            'invitation' => $invitation,
            'token' => $token,
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Referrer-Policy', 'no-referrer')
            ->header('X-Robots-Tag', 'noindex, nofollow, noarchive');
    }

    public function store(Request $request, string $token)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'confirmed', 'min:12'],
        ]);

        $result = DB::transaction(function () use ($validated, $token): array {
            $invitation = UserInvitation::query()
                ->where('token_hash', hash('sha256', $token))
                ->lockForUpdate()
                ->first();

            if ($invitation === null || $invitation->redeemed_at !== null || $invitation->revoked_at !== null || $invitation->expired_at !== null) {
                return ['status' => 'unavailable'];
            }

            if ($invitation->expires_at->isPast()) {
                $invitation->forceFill(['expired_at' => now()])->save();

                return ['status' => 'expired', 'invitation' => $invitation];
            }

            if (User::query()->where('email', $invitation->email)->exists()) {
                return ['status' => 'email_exists'];
            }

            $user = User::query()->create([
                'name' => $validated['name'],
                'email' => $invitation->email,
                'password' => Hash::make($validated['password']),
                'is_active' => true,
            ]);

            $invitation->forceFill([
                'redeemed_at' => now(),
                'redeemed_by_user_id' => $user->getKey(),
            ])->save();

            return ['status' => 'created', 'user' => $user, 'invitation' => $invitation];
        });

        if ($result['status'] === 'expired') {
            app(AuditLogger::class)->log(
                event: 'Invitation Expired',
                description: 'A user invitation expired before registration was completed.',
                subject: $result['invitation'],
                properties: ['invited_email' => $result['invitation']->email],
                logName: 'Access',
                tags: ['invitation', 'expired'],
            );

            return view('auth.invitation-unavailable');
        }

        if ($result['status'] === 'email_exists') {
            return response()->view('auth.invitation-unavailable', [], 200)->header('Cache-Control', 'no-store')->header('Referrer-Policy', 'no-referrer')->header('X-Robots-Tag', 'noindex, nofollow, noarchive');
        }

        if ($result['status'] !== 'created') {
            return view('auth.invitation-unavailable');
        }

        /** @var User $user */
        $user = $result['user'];
        /** @var UserInvitation $invitation */
        $invitation = $result['invitation'];

        app(AuditLogger::class)->log(
            event: 'Invitation Redeemed',
            description: 'A user completed registration using an invitation.',
            subject: $invitation,
            properties: [
                'invited_email' => $invitation->email,
                'new_user_id' => (int) $user->getKey(),
            ],
            logName: 'Access',
            tags: ['invitation', 'redeemed', 'user_registration'],
        );

        try {
            app(NotificationRuleService::class)->trigger('user.created', [
                'user_id' => (int) $user->getKey(),
                'user_name' => (string) $user->name,
                'user_email' => (string) $user->email,
                'user_status' => 'ACTIVE',
            ]);
        } catch (\Throwable $exception) {
            report($exception);
        }

        return response()->view('auth.invitation-complete', ['user' => $user])->header('Cache-Control', 'no-store')->header('Referrer-Policy', 'no-referrer')->header('X-Robots-Tag', 'noindex, nofollow, noarchive');
    }

    private function findInvitation(string $token): ?UserInvitation
    {
        return UserInvitation::query()
            ->where('token_hash', hash('sha256', $token))
            ->first();
    }

    private function markExpired(UserInvitation $invitation): void
    {
        if ($invitation->expired_at !== null) {
            return;
        }

        $invitation->forceFill(['expired_at' => now()])->save();

        app(AuditLogger::class)->log(
            event: 'Invitation Expired',
            description: 'A user invitation expired before registration was completed.',
            subject: $invitation,
            properties: ['invited_email' => $invitation->email],
            logName: 'Access',
            tags: ['invitation', 'expired'],
        );
    }
}
