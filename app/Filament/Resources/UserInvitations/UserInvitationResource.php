<?php

namespace App\\Filament\\Resources\\UserInvitations;

use App\\Filament\\Resources\\UserInvitations\\Pages\\CreateUserInvitation;
use App\\Filament\\Resources\\UserInvitations\\Pages\\ListUserInvitations;
use App\\Models\\User;
use App\\Models\\UserInvitation;
use App\\Services\\AccessAuthorizationService;
use BackedEnum;
use Filament\\Resources\\Resource;
use Filament\\Schemas\\Schema;
use Filament\\Support\\Icons\\Heroicon;
use Filament\\Tables\\Table;

class UserInvitationResource extends Resource
{
    protected static ?string $model = UserInvitation::class;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;
    protected static ?string $navigationLabel = 'Invitations';
    protected static string|\\UnitEnum|null $navigationGroup = 'Administration';
    protected static ?string $slug = 'user-invitations';

    public static function canViewAny(): bool
    {
        $user = auth()->guard('web')->user();

        return $user instanceof User
            && app(AccessAuthorizationService::class)->hasPermission($user, 'users.invitations.create');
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
        return \\App\\Filament\\Resources\\UserInvitations\\Schemas\\UserInvitationForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return \\App\\Filament\\Resources\\UserInvitations\\Tables\\UserInvitationsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUserInvitations::route('/'),
            'create' => CreateUserInvitation::route('/create'),
        ];
    }
}
