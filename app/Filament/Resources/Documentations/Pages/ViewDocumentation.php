<?php

namespace App\Filament\Resources\Documentations\Pages;

use App\Filament\Resources\Documentations\DocumentationResource;
use Filament\Actions\EditAction;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\AdvancedRichContentRenderer;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class ViewDocumentation extends ViewRecord
{
    protected static string $resource = DocumentationResource::class;

    public function getTitle(): string
    {
        return $this->record->title;
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()
                ->schema([
                    TextEntry::make('title')
                        ->label('')
                        ->size('3xl')
                        ->weight('bold')
                        ->extraAttributes([
                            'class' => 'tracking-tight',
                        ]),

                    Grid::make(3)
                        ->schema([
                            TextEntry::make('author.name')
                                ->label('Author')
                                ->badge()
                                ->color('gray'),

                            TextEntry::make('created_at')
                                ->label('Published')
                                ->dateTime()
                                ->badge()
                                ->color('gray'),

                            TextEntry::make('updated_at')
                                ->label('Last updated')
                                ->dateTime()
                                ->badge()
                                ->color('gray'),
                        ]),
                ])
                ->columnSpanFull(),

            Section::make('Article')
                ->schema([
                    TextEntry::make('content')
                        ->hiddenLabel()
                        ->html()
                        ->formatStateUsing(function (?string $state): ?string {
                            if (! filled($state)) {
                                return $state;
                            }

                            // Older documentation was stored as Markdown. Convert it
                            // separately; RichEditor HTML must use Filament's renderer.
                            if (! preg_match('/<\\/?[a-z][^>]*>/i', $state)) {
                                return Str::markdown($state, ['max_nesting_level' => 100]);
                            }

                            return AdvancedRichContentRenderer::make($state)
                                ->fileAttachmentsDisk('public')
                                ->fileAttachmentsVisibility('public')
                                ->toHtml();
                        })
                        ->columnSpanFull()
                        ->extraAttributes([
                            'class' => 'fi-prose documentation-article-content w-full max-w-none overflow-x-auto',
                        ]),
                ])
                ->columnSpanFull(),
        ]);
    }
}
