<?php

namespace App\Filament\Resources\Documentations\Pages;

use App\Filament\Resources\Documentations\DocumentationResource;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Infolists\Components\TextEntry;
use Kisame76\FilamentAdvancedRichEditor\Infolists\Components\AdvancedRichEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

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
            Action::make('exportPdf')
                ->label('Export PDF')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->url(fn (): string => route('documentations.pdf', $this->record))
                ->openUrlInNewTab(),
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
                    AdvancedRichEntry::make('content')
                        ->hiddenLabel()
                        ->anchorHeadings()
                        ->columnSpanFull()
                        ->extraAttributes([
                            'class' => 'fi-prose documentation-article-content w-full max-w-none overflow-x-auto',
                        ]),
                ])
                ->columnSpanFull(),
        ]);
    }
}
