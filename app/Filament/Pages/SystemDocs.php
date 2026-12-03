<?php

namespace App\Filament\Pages;

use App\Models\SystemDoc;
use App\Models\SystemDocModule;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Pages\Page;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Kisame76\FilamentAdvancedRichEditor\Infolists\Components\AdvancedRichEntry;

class SystemDocs extends Page
{
    protected static ?string $slug = 'system-docs-library';
    protected static bool $shouldRegisterNavigation = false;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-book-open';
    protected static ?SubNavigationPosition $subNavigationPosition = SubNavigationPosition::End;

    protected string $view = 'filament.pages.system-docs';

    public ?int $selectedModuleId = null;
    public ?int $selectedArticleId = null;

    public function mount(): void
    {
        $modules = SystemDocModule::query()
            ->whereHas('articles', fn ($query) => $query->where('is_published', true));

        $module = null;
        $requestedModuleId = request()->integer('module');

        if ($requestedModuleId) {
            $module = (clone $modules)->whereKey($requestedModuleId)->first();
        }

        $module ??= (clone $modules)->orderBy('sort_order')->orderBy('name')->first();
        $this->selectedModuleId = $module?->id;

        $requestedArticleId = request()->integer('article');

        if ($requestedArticleId && $module) {
            $article = SystemDoc::query()
                ->whereKey($requestedArticleId)
                ->where('module_id', $module->id)
                ->where('is_published', true)
                ->first();

            $this->selectedArticleId = $article?->id;
        }
    }

    /** @return array<NavigationItem> */
    public function getSubNavigation(): array
    {
        return SystemDocModule::query()
            ->whereHas('articles', fn ($query) => $query->where('is_published', true))
            ->withCount(['articles as published_articles_count' => fn ($query) => $query->where('is_published', true)])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(fn (SystemDocModule $module): NavigationItem => NavigationItem::make($module->name)
                ->icon(Heroicon::OutlinedFolder)
                ->badge((string) $module->published_articles_count)
                ->url(static::getUrl(['module' => $module->id], panel: 'admin'))
                ->isActiveWhen(fn (): bool => $this->selectedModuleId === $module->id))
            ->all();
    }

    public function content(Schema $schema): Schema
    {
        $article = $this->selectedArticleId
            ? SystemDoc::query()
                ->whereKey($this->selectedArticleId)
                ->where('module_id', $this->selectedModuleId)
                ->where('is_published', true)
                ->first()
            : null;

        return $schema->components([
            Section::make()
                ->schema([
                    TextEntry::make('title')
                        ->label('')
                        ->state(fn (): string => $article?->title ?? '')
                        ->size('3xl')
                        ->weight('bold')
                        ->extraAttributes([
                            'class' => 'tracking-tight',
                        ])
                        ->hidden(fn (): bool => $article === null),
                ])
                ->columnSpanFull()
                ->hidden(fn (): bool => $article === null),

            Section::make('Article')
                ->schema([
                    AdvancedRichEntry::make('content')
                        ->hiddenLabel()
                        ->state(fn (): string => $article?->content ?? '')
                        ->anchorHeadings()
                        ->columnSpanFull()
                        ->extraAttributes([
                            'class' => 'fi-prose documentation-article-content w-full max-w-none overflow-x-auto',
                        ]),
                ])
                ->columnSpanFull()
                ->hidden(fn (): bool => $article === null),
        ]);
    }

    public function selectArticle(int $articleId): void
    {
        $article = SystemDoc::query()
            ->whereKey($articleId)
            ->where('module_id', $this->selectedModuleId)
            ->where('is_published', true)
            ->firstOrFail();

        $this->selectedArticleId = $article->id;
    }

    public function backToArticles(): void
    {
        $this->selectedArticleId = null;
    }

    protected function getViewData(): array
    {
        $selectedModule = $this->selectedModuleId
            ? SystemDocModule::query()->find($this->selectedModuleId)
            : null;

        $articles = $selectedModule
            ? $selectedModule->articles()
                ->where('is_published', true)
                ->orderBy('sort_order')
                ->orderBy('title')
                ->get()
            : collect();

        $selectedArticle = $this->selectedArticleId
            ? $articles->firstWhere('id', $this->selectedArticleId)
            : null;

        return compact('selectedModule', 'articles', 'selectedArticle');
    }
}
