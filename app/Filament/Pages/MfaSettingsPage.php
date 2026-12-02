<?php

namespace App\Filament\Pages;

use App\Services\AuditLogger;
use App\Settings\MfaSettings;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MfaSettingsPage extends SettingsPage
{
    protected static string $settings = MfaSettings::class;

    protected static ?string $navigationLabel = 'Multi-factor Authentication';
    protected static ?string $title = 'Multi-factor Authentication';
    protected static ?string $slug = 'multi-factor-authentication';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shield-check';
    protected static string|\UnitEnum|null $navigationGroup = 'Administration';
    protected static ?int $navigationSort = 5;

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Login verification')
                ->description('Authenticator enrolment remains mandatory for every account. This switch only controls whether a TOTP code is requested when an enrolled user starts a new session.')
                ->schema([
                    Toggle::make('login_challenge_enabled')
                        ->label('Require authenticator code at login')
                        ->helperText('When disabled, users still remain enrolled. Their authenticator secrets and recovery codes are retained, and mandatory setup remains enforced for accounts that have not enrolled.')
                        ->default(true)
                        ->required(),
                ]),
        ]);
    }

    protected function getSavedNotification(): Notification
    {
        return Notification::make()
            ->success()
            ->title('MFA Settings Saved')
            ->body(app(MfaSettings::class)->login_challenge_enabled
                ? 'Authenticator codes will be requested at new logins.'
                : 'Authenticator codes will not be requested at new logins. Enrolment remains mandatory.');
    }

    protected function afterSave(): void
    {
        app(AuditLogger::class)->log(
            event: 'MFA Login Challenge Setting Updated',
            description: 'The global authenticator login challenge setting was updated.',
            properties: [
                'login_challenge_enabled' => app(MfaSettings::class)->login_challenge_enabled,
            ],
            logName: 'Security',
            tags: ['security', 'mfa', 'settings'],
        );
    }
}
