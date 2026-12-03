<?php

namespace App\Filament\Pages;

use App\Models\SystemDoc;
use App\Models\SystemDocModule;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Pages\Page;
use Livewire\Attributes\Url;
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

    #[Url(as: 'module')]
    public ?string $moduleSlug = null;

    #[Url(as: 'article')]
    public ?string $articleSlug = null;

    public ?int $selectedModuleId = null;
    public ?int $selectedArticleId = null;
    public string $search = '';

    public function mount(): void
    {
        $modules = SystemDocModule::query()
            ->whereHas('articles', fn ($query) => $query->where('is_published', true));

        $module = $this->moduleSlug
            ? (clone $modules)->where('slug', $this->moduleSlug)->first()
            : null;

        $module ??= (clone $modules)->orderBy('sort_order')->orderBy('name')->first();

        abort_unless($module, 404);

        $this->selectedModuleId = $module->id;
        $this->moduleSlug = $module->slug;

        if (filled($this->articleSlug)) {
            $article = SystemDoc::query()
                ->where('module_id', $module->id)
                ->where('slug', $this->articleSlug)
                ->where('is_published', true)
                ->first();

            abort_unless($article, 404);

            $this->selectedArticleId = $article->id;
        }
    }

    /** @return array<NavigationItem> */
    public function getSubNavigation(): array
    {
        return SystemDocModule::query()
            ->whereHas('articles', fn ($query) => $query->where('is_published', true))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(fn (SystemDocModule $module): NavigationItem => NavigationItem::make($module->name)
                ->icon(Heroicon::OutlinedFolder)
                ->url(static::getUrl(['module' => $module->slug], panel: 'admin'))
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
            AdvancedRichEntry::make('content')
                ->hiddenLabel()
                ->state(fn (): string => $article?->content ?? '')
                ->anchorHeadings()
                ->columnSpanFull()
                ->extraAttributes([
                    'class' => 'fi-prose documentation-article-content w-full max-w-none overflow-x-auto',
                ])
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
        $this->articleSlug = $article->slug;
    }

    public function backToArticles(): void
    {
        $this->selectedArticleId = null;
        $this->articleSlug = null;
    }

    protected function getViewData(): array
    {
        $selectedModule = $this->selectedModuleId
            ? SystemDocModule::query()->find($this->selectedModuleId)
            : null;

        $articles = $selectedModule
            ? $selectedModule->articles()
                ->where('is_published', true)
                ->when(filled($this->search), fn ($query) => $query->where('title', 'like', '%' . trim($this->search) . '%'))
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
