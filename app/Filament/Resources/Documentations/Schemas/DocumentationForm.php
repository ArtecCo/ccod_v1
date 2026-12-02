<?php

namespace App\Filament\Resources\Documentations\Schemas;

use Kisame76\FilamentAdvancedRichEditor\Forms\Components\AdvancedRichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class DocumentationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Document details')
                ->description('Set the title and URL-friendly identifier for this documentation page.')
                ->schema([
                    Grid::make(2)
                        ->schema([
                            TextInput::make('title')
                                ->label('Document title')
                                ->placeholder('e.g. Azure subscription onboarding')
                                ->required()
                                ->maxLength(255)
                                ->live(onBlur: true)
                                ->afterStateUpdated(function ($state, callable $set): void {
                                    if (filled($state)) {
                                        $set('slug', Str::slug($state));
                                    }
                                }),

                            TextInput::make('slug')
                                ->label('Page URL')
                                ->helperText('Used in the documentation URL.')
                                ->required()
                                ->unique(ignoreRecord: true)
                                ->maxLength(255),
                        ]),
                ])
                ->columnSpanFull(),

            Section::make('Documentation content')
                ->description('Write and format the page using the rich-text toolbar.')
                ->schema([
                    AdvancedRichEditor::make('content')
                        ->label('Content')
                        ->inlineLabel(false)
                        ->required()
                        ->fileAttachmentsDisk('public')
                        ->fileAttachmentsDirectory('documentation-images')
                        ->fileAttachmentsVisibility('public')
                        ->extraAttributes(['class' => 'documentation-rich-editor'])
                        ->preventFileAttachmentPathTampering()
                        ->imageFloat()
                        ->fontSize()
                        ->fontSizeOptions(min: 12, max: 36, step: 2, default: 17)
                        ->previewStylesheets([asset('css/documentation-preview.css')])
                        ->previewWrapperClass('ccod-documentation-preview')
                        ->columnSpanFull()
                        // Let the editor grow with its content so the page scrolls
                        // naturally instead of trapping typing inside a fixed area.
                        ->minHeight('24rem')
                        ->stickyToolbar()
                        ->toolbarButtons([
                            ['bold', 'italic', 'underline', 'strike', 'subscript', 'superscript', 'link'],
                            ['h2', 'h3', 'fontSize'],
                            ['alignStart', 'alignCenter', 'alignEnd'],
                            ['blockquote', 'codeBlock', 'bulletList', 'orderedList'],
                            ['table', 'attachFiles'],
                            ['undo', 'redo'],
                        ])
                        // Existing pages were stored as Markdown. Convert them for
                        // editing without changing the database until the page is saved.
                        ->formatStateUsing(function (?string $state): ?string {
                            if (! filled($state)) {
                                return $state;
                            }

                            return preg_match('/<\/?[a-z][^>]*>/i', $state)
                                ? $state
                                : Str::markdown($state);
                        }),
                ])
                ->columnSpanFull(),
        ]);
    }
}
