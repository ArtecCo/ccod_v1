<?php

namespace App\Filament\Resources\DeveloperInvitations;

use App\Models\DeveloperInvitation;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class DeveloperInvitationResource extends Resource
{
    protected static ?string $model = DeveloperInvitation::class;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;
    protected static ?string $navigationLabel = 'Developer invitations';
    protected static string|\UnitEnum|null $navigationGroup = 'Administration';
    protected static ?string $slug = 'developer-invitations';

    public static function canViewAny(): bool
    {
        return (bool) auth()->guard('developers')->user()?->is_active;
    }

    public static function canCreate(): bool
    {
        return static::canViewAny();
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return static::canViewAny();
    }

    public static function form(Schema $schema): Schema
    {
        return \App\Filament\Resources\DeveloperInvitations\Schemas\DeveloperInvitationForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return \App\Filament\Resources\DeveloperInvitations\Tables\DeveloperInvitationsTable::configure($table);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListDeveloperInvitations::route('/')];
    }
}
