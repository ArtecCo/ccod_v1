<?php

namespace App\Filament\Pages;

use App\Models\Developer;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DeveloperProfile extends Page
{
    protected static ?string $navigationLabel = 'Account';
    protected static ?string $title = 'Account';
    protected static ?string $slug = 'account';
    protected static string|\\UnitEnum|null $navigationGroup = 'Administration';
    protected static ?int $navigationSort = 1;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-user-circle';

    public static function shouldRegisterNavigation(): bool
    {
        return true;
    }

    public function getDeveloper(): Developer
    {
        return auth()->guard('developers')->user();
    }

    public function content(Schema $schema): Schema
    {
        $developer = $this->getDeveloper();

        return $schema->components([
            Section::make('Account details')
                ->description('Your Developer portal account information.')
                ->schema([
                    Grid::make(2)->schema([
                        TextEntry::make('name')->label('Name')->state($developer->name),
                        TextEntry::make('email')->label('Email address')->state($developer->email),
                        TextEntry::make('status')->label('Account status')->badge()
                            ->color($developer->is_active ? 'success' : 'danger')
                            ->state($developer->is_active ? 'Active' : 'Inactive'),
                        TextEntry::make('created_at')->label('Account created')->state($developer->created_at?->format('d M Y, H:i') ?? '—'),
                    ]),
                ])
                ->columnSpanFull(),
        ]);
    }

    public function getHeaderActions(): array
    {
        return [
            Action::make('changePassword')
                ->label('Change password')
                ->icon('heroicon-o-key')
                ->url(fn (): string => route('password-management.change.developer')),
        ];
    }
}
