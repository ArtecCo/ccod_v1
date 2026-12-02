<?php

namespace App\\Settings;

use Spatie\\LaravelSettings\\Settings;

class MfaSettings extends Settings
{
    public bool $login_challenge_enabled = true;

    public static function group(): string
    {
        return 'mfa';
    }
}
