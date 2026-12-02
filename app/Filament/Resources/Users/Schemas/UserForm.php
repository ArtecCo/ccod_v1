<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Account')
                ->description('Basic identity and account status.')
                ->icon('heroicon-o-user-circle')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    TextInput::make('name')->label('Full name')->placeholder('Enter the user name')->required()->maxLength(255),
                    TextInput::make('email')->email()->required()->unique(ignoreRecord: true)->placeholder('name@example.com'),
                    Toggle::make('is_active')->label('Active account')->default(true)->inline(false)->helperText('Inactive users cannot sign in to the admin panel.'),
                    Select::make('userGroups')
                        ->relationship('userGroups', 'name')
                        ->label('User Groups')
                        ->multiple()
                        ->searchable()
                        ->preload()
                        ->placeholder('Select user groups')
                        ->helperText('Access and role are determined by the selected user groups.')
                        ->columnSpanFull(),
                ]),
        ]);
    }
}
