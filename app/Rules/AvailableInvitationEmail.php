<?php

namespace App\Rules;

use App\Models\User;
use App\Models\UserInvitation;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class AvailableInvitationEmail implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $email = mb_strtolower(trim((string) $value));

        if (User::query()->whereRaw('LOWER(email) = ?', [$email])->exists()) {
            $fail('An account already exists for this email address.');

            return;
        }

        $pending = UserInvitation::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->whereNull('redeemed_at')
            ->whereNull('revoked_at')
            ->whereNull('expired_at')
            ->where('expires_at', '>', now())
            ->exists();

        if ($pending) {
            $fail('A valid invitation already exists for this email address.');
        }
    }
}
