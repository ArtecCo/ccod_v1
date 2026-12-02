<?php

namespace App\Filament\Resources\UserInvitations;

use App\Models\Developer;
use App\Models\User;
use App\Models\UserInvitation;
use App\Services\AccessAuthorizationService;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class UserInvitationResource extends Resource
{
    protected static ?string $model = UserInvitation::class;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;
    protected static ?string $navigationLabel = 'User invitations';
    protected static string|\UnitEnum|null $navigationGroup = 'Administration';
    protected static ?string $slug = 'user-invitations';

    public static function canViewAny(): bool
    {
        $guard = Filament::getCurrentPanel()?->getAuthGuard() ?? 'web';
        $actor = auth()->guard($guard)->user();

        if ($actor instanceof Developer) {
            return $actor->is_active;
        }

        return $actor instanceof User
            && app(AccessAuthorizationService::class)->hasPermission($actor, 'users.invitations.create');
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
        return \App\Filament\Resources\UserInvitations\Schemas\UserInvitationForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return \App\Filament\Resources\UserInvitations\Tables\UserInvitationsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUserInvitations::route('/'),
        ];
    }
}
