<?php

namespace App\Filament\Resources\UserInvitations\Schemas;

use App\Models\User;
use App\Models\UserInvitation;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UserInvitationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('New invitation')
                ->description('Create a one-time registration link. It expires automatically after 24 hours.')
                ->schema([
                    TextInput::make('email')
                        ->label('Employee email address')
                        ->email()
                        ->required()
                        ->maxLength(255)
                        ->dehydrateStateUsing(fn (?string $state): string => mb_strtolower(trim((string) $state)))
                        ->rules([
                            function (string $attribute, mixed $value, \Closure $fail): void {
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
                            },
                        ]),
                ]),
        ]);
    }
}
