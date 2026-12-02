<?php

namespace App\Filament\Pages;

use App\Models\Developer;
use App\Models\User;
use App\Services\AuditLogger;
use App\Settings\MfaSettings;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\DB;

class MfaSettingsPage extends SettingsPage
{
    protected static string $settings = MfaSettings::class;

    protected static ?string $navigationLabel = 'Multi-factor Authentication';
    protected static ?string $title = 'Multi-factor Authentication';
    protected static ?string $slug = 'multi-factor-authentication';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shield-check';
    protected static string|\UnitEnum|null $navigationGroup = 'Administration';
    protected static ?int $navigationSort = 5;

    public static function canAccess(): bool
    {
        $developer = auth()->guard('developers')->user();

        return $developer instanceof Developer && (bool) $developer->is_active;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('resetAccountMfa')
                ->label('Reset account MFA')
                ->icon('heroicon-o-arrow-path')
                ->color('warning')
                ->modalHeading('Reset authenticator enrolment')
                ->modalDescription('This clears the selected account’s authenticator secret and recovery codes. The account will be required to enrol a new authenticator the next time it signs in. The password, roles, and access remain unchanged.')
                ->modalSubmitActionLabel('Reset MFA enrolment')
                ->form([
                    Select::make('account_type')
                        ->label('Account type')
                        ->options([
                            'user' => 'Admin user',
                            'developer' => 'Developer account',
                        ])
                        ->required()
                        ->native(false)
                        ->live()
                        ->afterStateUpdated(fn (callable $set) => $set('account_id', null)),
                    Select::make('account_id')
                        ->label('Account')
                        ->options(fn ($get): array => match ($get('account_type')) {
                            'user' => User::query()
                                ->orderBy('name')
                                ->get()
                                ->mapWithKeys(fn (User $account): array => [
                                    $account->getKey() => $account->name.' ('.$account->email.')',
                                ])
                                ->all(),
                            'developer' => Developer::query()
                                ->orderBy('name')
                                ->get()
                                ->mapWithKeys(fn (Developer $account): array => [
                                    $account->getKey() => $account->name.' ('.$account->email.')',
                                ])
                                ->all(),
                            default => [],
                        })
                        ->required()
                        ->searchable()
                        ->native(false)
                        ->helperText('Admin users and developer accounts are separate, even when they share an email address. Select the exact account type and account.')
                        ->disabled(fn ($get): bool => blank($get('account_type'))),
                ])
                ->modalWidth('lg')
                ->requiresConfirmation()
                ->action(function (array $data, AuditLogger $auditLogger): void {
                    $actor = auth()->guard('developers')->user();

                    abort_unless($actor instanceof Developer && $actor->is_active, 403);

                    $type = $data['account_type'] ?? null;
                    $id = filter_var($data['account_id'] ?? null, FILTER_VALIDATE_INT);

                    abort_unless(in_array($type, ['user', 'developer'], true) && $id !== false, 422);

                    $modelClass = $type === 'user' ? User::class : Developer::class;

                    $account = DB::transaction(function () use ($modelClass, $id) {
                        $account = $modelClass::query()->lockForUpdate()->findOrFail($id);

                        $account->forceFill([
                            'app_authentication_secret' => null,
                            'app_authentication_recovery_codes' => null,
                        ])->save();

                        return $account;
                    });

                    $auditLogger->log(
                        event: 'MFA Enrollment Reset',
                        description: 'An account’s authenticator enrolment and recovery codes were reset by a developer.',
                        subject: $account,
                        properties: [
                            'account_type' => $type,
                            'account_id' => (int) $account->getKey(),
                            'account_email' => (string) $account->email,
                            'reset_by_developer_id' => (int) $actor->getKey(),
                        ],
                        logName: 'Security',
                        tags: ['security', 'mfa', 'enrollment-reset'],
                    );

                    Notification::make()
                        ->success()
                        ->title('MFA enrolment reset')
                        ->body('The selected account must enrol a new authenticator at its next sign-in.')
                        ->send();
                }),
        ];
    }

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

    public function getSavedNotification(): Notification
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
