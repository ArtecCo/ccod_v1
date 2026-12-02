<?php

namespace App\\Filament\\Auth;

use Filament\\Auth\\MultiFactor\\MultiFactorChallenge;
use Filament\\Auth\\Pages\\Login as BaseLogin;

class Login extends BaseLogin
{
    protected function getMultiFactorChallenge(): MultiFactorChallenge
    {
        return app(ConditionalMultiFactorChallenge::class);
    }
}
