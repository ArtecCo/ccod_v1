<?php

use Spatie\\LaravelSettings\\Migrations\\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('mfa.login_challenge_enabled', true);
    }
};
