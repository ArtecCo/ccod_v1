<?php

namespace App\Filament\Resources\SystemDocs;

use App\Filament\Resources\SystemDocs\Pages\CreateSystemDoc;
use App\Filament\Resources\SystemDocs\Pages\EditSystemDoc;
use App\Filament\Resources\SystemDocs\Pages\ListSystemDocs;
use App\Models\SystemDoc;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use Kisame76\FilamentAdvancedRichEditor\Forms\Components\AdvancedRichEditor;

class SystemDocResource extends Resource
{
    protected static ?string $model = SystemDoc::class;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;
    protected static ?string $navigationLabel = 'Articles';
    protected static string|\UnitEnum|null $navigationGroup = 'System Docs';
    protected static ?int $navigationSort = 2;

    public static function canViewAny(): bool
    {
        return auth()->guard('developers')->user()?->is_active === true;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Article details')->schema([
                Select::make('module_id')->label('Module')->relationship('module', 'name')->required()->searchable()->preload(),
                TextInput::make('title')->required()->maxLength(255)->live(onBlur: true)
                    ->afterStateUpdated(fn ($state, callable $set) => filled($state) ? $set('slug', Str::slug($state)) : null),
                TextInput::make('slug')->required()->unique(ignoreRecord: true)->maxLength(255),
                TextInput::make('sort_order')->numeric()->integer()->default(0)->required(),
                Toggle::make('is_published')->label('Published')->default(false),
                Toggle::make('is_restricted')
                    ->label('Restricted documentation')
                    ->helperText('Only developers, Super Admins, and users whose role has the restricted documentation permission can view this article.')
                    ->default(false),
            ])->columns(2),
            Section::make('Article content')->schema([
                AdvancedRichEditor::make('content')->label('Content')->required()
                    ->fileAttachmentsDisk('public')
                    ->fileAttachmentsDirectory('system-doc-images')
                    ->fileAttachmentsVisibility('public')
                    ->preventFileAttachmentPathTampering()
                    ->imageFloat()->fontSize()->fontSizeOptions(min: 12, max: 36, step: 2, default: 17)
                    ->previewStylesheets([asset('css/documentation-preview.css')])
                    ->previewWrapperClass('ccod-documentation-preview')
                    ->minHeight('24rem')->stickyToolbar()
                    ->toolbarButtons([
                        ['bold', 'italic', 'underline', 'strike', 'subscript', 'superscript', 'link'],
                        ['h2', 'h3', 'fontSize'],
                        ['alignStart', 'alignCenter', 'alignEnd'],
                        ['blockquote', 'codeBlock', 'bulletList', 'orderedList'],
                        ['table', 'attachFiles'],
                        ['undo', 'redo'],
                    ])
                    ->formatStateUsing(function (?string $state): ?string {
                        if (! filled($state)) return $state;
                        return preg_match('/<\/?[a-z][^>]*>/i', $state) ? $state : Str::markdown($state);
                    }),
            ])->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('sort_order')->columns([
            TextColumn::make('title')->searchable()->sortable(),
            TextColumn::make('module.name')->label('Module')->sortable(),
            IconColumn::make('is_published')->boolean()->label('Published'),
            IconColumn::make('is_restricted')->boolean()->label('Restricted'),
            TextColumn::make('author.name')->label('Author'),
            TextColumn::make('updated_at')->dateTime()->sortable(),
        ])->filters([
            SelectFilter::make('module')->relationship('module', 'name'),
            TernaryFilter::make('is_published')->label('Publication status'),
            TernaryFilter::make('is_restricted')->label('Restricted documentation'),
        ])->reorderable('sort_order');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSystemDocs::route('/'),
            'create' => CreateSystemDoc::route('/create'),
            'edit' => EditSystemDoc::route('/{record}/edit'),
        ];
    }
}
