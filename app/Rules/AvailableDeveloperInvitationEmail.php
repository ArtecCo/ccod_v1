<?php

namespace App\Rules;

use App\Models\Developer;
use App\Models\DeveloperInvitation;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class AvailableDeveloperInvitationEmail implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $email = mb_strtolower(trim((string) $value));

        if (Developer::query()->whereRaw('LOWER(email) = ?', [$email])->exists()) {
            $fail('A Developer account already exists for this email address.');
            return;
        }

        $pending = DeveloperInvitation::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->whereNull('redeemed_at')
            ->whereNull('revoked_at')
            ->whereNull('expired_at')
            ->where('expires_at', '>', now())
            ->exists();

        if ($pending) {
            $fail('A valid Developer invitation already exists for this email address.');
        }
    }
}
