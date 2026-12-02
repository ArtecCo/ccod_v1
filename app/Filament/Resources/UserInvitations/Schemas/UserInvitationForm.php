<?php

namespace App\Filament\Resources\UserInvitations\Schemas;

use App\Rules\AvailableInvitationEmail;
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
                            new AvailableInvitationEmail(),
                        ]),
                ]),
        ]);
    }
}
