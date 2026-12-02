<?php

namespace App\Filament\Resources\UserInvitations\Schemas;

use App\Rules\AvailableInvitationEmail;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class UserInvitationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('email')
                ->label('Employee email address')
                ->placeholder('employee@company.com')
                ->email()
                ->required()
                ->maxLength(255)
                ->autocomplete('email')
                ->dehydrateStateUsing(fn (?string $state): string => mb_strtolower(trim((string) $state)))
                ->rules([
                    new AvailableInvitationEmail(),
                ]),
        ]);
    }
}
