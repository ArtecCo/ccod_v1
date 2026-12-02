<?php

namespace App\Livewire\Auth;

use App\Models\User;
use App\Models\UserInvitation;
use App\Services\AuditLogger;
use App\Services\NotificationRuleService;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Component;

class RegisterInvitation extends Component implements HasSchemas
{
    use InteractsWithSchemas;

    public string $token;

    public array $data = [];

    public function mount(string $token): void
    {
        $this->token = $token;
        $invitation = $this->findUsableInvitation();

        abort_unless($invitation, 404);

        $this->form->fill(['email' => $invitation->email]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                TextInput::make('email')
                    ->label('Invited email address')
                    ->email()
                    ->disabled()
                    ->dehydrated(false),
                TextInput::make('name')
                    ->label('Full name')
                    ->required()
                    ->maxLength(255)
                    ->autocomplete('name')
                    ->autofocus(),
                TextInput::make('password')
                    ->label('Password')
                    ->password()
                    ->revealable()
                    ->required()
                    ->minLength(12)
                    ->autocomplete('new-password')
                    ->helperText('Use at least 12 characters.'),
                TextInput::make('password_confirmation')
                    ->label('Confirm password')
                    ->password()
                    ->required()
                    ->revealable()
                    ->required()
                    ->dehydrated()
                    ->autocomplete('new-password'),
            ]);
    }

    public function register(): mixed
    {
        $data = $this->form->getState();
        validator($data, [
            'name' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ])->validate();

        $result = DB::transaction(function () use ($data): array {
            $invitation = UserInvitation::query()
                ->where('token_hash', hash('sha256', $this->token))
                ->lockForUpdate()
                ->first();

            if (! $invitation || $invitation->redeemed_at || $invitation->revoked_at || $invitation->expired_at || $invitation->expires_at->isPast()) {
                return ['status' => 'unavailable'];
            }

            if (User::query()->where('email', $invitation->email)->exists()) {
                return ['status' => 'unavailable'];
            }

            $user = User::query()->create([
                'name' => $data['name'],
                'email' => $invitation->email,
                'password' => Hash::make($data['password']),
                'is_active' => true,
            ]);

            $invitation->forceFill([
                'redeemed_at' => now(),
                'redeemed_by_user_id' => $user->getKey(),
            ])->save();

            return ['status' => 'created', 'user' => $user, 'invitation' => $invitation];
        });

        if ($result['status'] !== 'created') {
            return redirect()->route('invitations.register.unavailable');
        }

        /** @var User $user */
        $user = $result['user'];
        /** @var UserInvitation $invitation */
        $invitation = $result['invitation'];

        app(AuditLogger::class)->log(
            event: 'Invitation Redeemed',
            description: 'A user completed registration using an invitation.',
            subject: $invitation,
            properties: ['invited_email' => $invitation->email, 'new_user_id' => (int) $user->getKey()],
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

        return redirect()->route('invitations.register.complete');
    }

    private function findUsableInvitation(): ?UserInvitation
    {
        $invitation = UserInvitation::query()
            ->where('token_hash', hash('sha256', $this->token))
            ->first();

        if (! $invitation || $invitation->expires_at->isPast() || $invitation->redeemed_at || $invitation->revoked_at || $invitation->expired_at) {
            return null;
        }

        return $invitation;
    }

    public function render()
    {
        return view('livewire.auth.register-invitation');
    }
}
