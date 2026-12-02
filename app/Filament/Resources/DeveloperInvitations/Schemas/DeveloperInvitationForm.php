<?php

namespace App\Filament\Resources\DeveloperInvitations\Schemas;

use App\Rules\AvailableDeveloperInvitationEmail;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class DeveloperInvitationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('email')
                ->label('Developer email address')
                ->placeholder('developer@company.com')
                ->email()
                ->required()
                ->maxLength(255)
                ->autocomplete('email')
                ->dehydrateStateUsing(fn (?string $state): string => mb_strtolower(trim((string) $state)))
                ->rules([new AvailableDeveloperInvitationEmail()]),
        ]);
    }
}
