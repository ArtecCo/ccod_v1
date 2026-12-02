<?php

namespace App\Http\Controllers;

use App\Models\Developer;
use App\Models\DeveloperInvitation;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DeveloperInvitationRegistrationController
{
    public function show(string $token)
    {
        $invitation = DeveloperInvitation::query()
            ->where('token_hash', hash('sha256', $token))
            ->first();

        if (! $invitation || ! $invitation->isPending()) {
            if ($invitation && $invitation->expires_at?->isPast() && ! $invitation->expired_at) {
                $invitation->forceFill(['expired_at' => now()])->save();
            }

            return response()->view('auth.developer-invitation-unavailable', [], 200)
                ->header('Cache-Control', 'no-store')
                ->header('Referrer-Policy', 'no-referrer')
                ->header('X-Robots-Tag', 'noindex, nofollow, noarchive');
        }

        return response()->view('auth.developer-invitation-register', ['token' => $token, 'invitation' => $invitation])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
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
            $invitation = DeveloperInvitation::query()
                ->where('token_hash', hash('sha256', $token))
                ->lockForUpdate()
                ->first();

            if (! $invitation || ! $invitation->isPending()) {
                return ['status' => 'unavailable'];
            }

            if (Developer::query()->where('email', $invitation->email)->exists()) {
                return ['status' => 'unavailable'];
            }

            $developer = Developer::query()->create([
                'name' => $validated['name'],
                'email' => $invitation->email,
                'password' => Hash::make($validated['password']),
                'is_active' => true,
            ]);

            $invitation->forceFill([
                'redeemed_at' => now(),
                'redeemed_by_developer_id' => $developer->getKey(),
            ])->save();

            return ['status' => 'created', 'developer' => $developer, 'invitation' => $invitation];
        });

        if ($result['status'] !== 'created') {
            return response()->view('auth.developer-invitation-unavailable', [], 200)
                ->header('Cache-Control', 'no-store')
                ->header('Referrer-Policy', 'no-referrer')
                ->header('X-Robots-Tag', 'noindex, nofollow, noarchive');
        }

        /** @var Developer $developer */
        $developer = $result['developer'];
        /** @var DeveloperInvitation $invitation */
        $invitation = $result['invitation'];

        app(AuditLogger::class)->log(
            event: 'Developer Invitation Redeemed',
            description: 'A Developer completed registration using an invitation.',
            subject: $invitation,
            properties: [
                'invited_email' => $invitation->email,
                'new_developer_id' => (int) $developer->getKey(),
            ],
            logName: 'Access',
            tags: ['developer_invitation', 'redeemed', 'developer_registration'],
        );

        return response()->view('auth.developer-invitation-complete', ['developer' => $developer])
            ->header('Cache-Control', 'no-store')
            ->header('Referrer-Policy', 'no-referrer')
            ->header('X-Robots-Tag', 'noindex, nofollow, noarchive');
    }
}
