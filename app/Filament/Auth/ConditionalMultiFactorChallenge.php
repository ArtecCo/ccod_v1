<?php

namespace App\\Filament\\Auth;

use App\\Settings\\MfaSettings;
use Filament\\Auth\\MultiFactor\\Contracts\\MultiFactorAuthenticationProvider;
use Filament\\Auth\\MultiFactor\\MultiFactorChallenge;
use Illuminate\\Contracts\\Auth\\Authenticatable;

class ConditionalMultiFactorChallenge extends MultiFactorChallenge
{
    public function getFirstEnabledProvider(Authenticatable $user): ?MultiFactorAuthenticationProvider
    {
        if (! app(MfaSettings::class)->login_challenge_enabled) {
            return null;
        }

        return parent::getFirstEnabledProvider($user);
    }
}
