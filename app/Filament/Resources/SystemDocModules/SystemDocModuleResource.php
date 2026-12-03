<?php

namespace App\\Filament\\Resources\\SystemDocModules;

use App\\Filament\\Resources\\SystemDocModules\\Pages\\CreateSystemDocModule;
use App\\Filament\\Resources\\SystemDocModules\\Pages\\EditSystemDocModule;
use App\\Filament\\Resources\\SystemDocModules\\Pages\\ListSystemDocModules;
use App\\Models\\SystemDocModule;
use BackedEnum;
use Filament\\Actions\\DeleteAction;
use Filament\\Forms\\Components\\TextInput;
use Filament\\Forms\\Components\\Textarea;
use Filament\\Resources\\Resource;
use Filament\\Schemas\\Schema;
use Filament\\Support\\Icons\\Heroicon;
use Filament\\Tables\\Columns\\TextColumn;
use Filament\\Tables\\Table;

class SystemDocModuleResource extends Resource
{
    protected static ?string $model = SystemDocModule::class;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFolder;
    protected static ?string $navigationLabel = 'Modules';
    protected static string|\\UnitEnum|null $navigationGroup = 'System Docs';
    protected static ?int $navigationSort = 1;

    public static function canViewAny(): bool
    {
        return auth()->guard('developers')->user()?->is_active === true;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required()->maxLength(255)->live(onBlur: true)
                ->afterStateUpdated(fn ($state, callable $set) => filled($state) ? $set('slug', \\Illuminate\\Support\\Str::slug($state)) : null),
            TextInput::make('slug')->required()->unique(ignoreRecord: true)->maxLength(255),
            Textarea::make('description')->rows(3)->columnSpanFull(),
            TextInput::make('sort_order')->numeric()->integer()->default(0)->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('sort_order')->columns([
            TextColumn::make('name')->searchable()->sortable(),
            TextColumn::make('slug')->copyable(),
            TextColumn::make('articles_count')->counts('articles')->label('Articles')->sortable(),
            TextColumn::make('sort_order')->sortable(),
            TextColumn::make('updated_at')->dateTime()->sortable(),
        ])->recordActions([
            DeleteAction::make()
                ->visible(fn (SystemDocModule $record): bool => ! $record->articles()->exists()),
        ])->reorderable('sort_order');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSystemDocModules::route('/'),
            'create' => CreateSystemDocModule::route('/create'),
            'edit' => EditSystemDocModule::route('/{record}/edit'),
        ];
    }
}
