<?php

namespace App\Filament\Pages;

use App\Models\SystemDoc;
use App\Models\SystemDocModule;
use App\Models\User;
use App\Services\AccessAuthorizationService;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Kisame76\FilamentAdvancedRichEditor\Infolists\Components\AdvancedRichEntry;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

class SystemDocs extends Page
{
    use WithPagination;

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
    public bool $returnToAllDocs = false;

    private function canViewRestrictedDocs(): bool
    {
        if (auth()->guard('developers')->user()?->is_active === true) {
            return true;
        }

        $user = auth()->guard('web')->user();

        return $user instanceof User
            && $user->is_active
            && app(AccessAuthorizationService::class)->hasPermission($user, 'documentation.restricted.view');
    }

    private function visibleArticlesQuery()
    {
        return SystemDoc::query()
            ->where('is_published', true)
            ->when(! $this->canViewRestrictedDocs(), fn ($query) => $query->where('is_restricted', false));
    }

    public function mount(): void
    {
        if (blank($this->moduleSlug)) {
            $this->moduleSlug = 'all';
            $this->selectedModuleId = null;

            return;
        }

        if ($this->moduleSlug === 'all') {
            $this->selectedModuleId = null;

            return;
        }

        $modules = SystemDocModule::query()
            ->whereHas('articles', function ($query): void {
                $query->where('is_published', true)
                    ->when(! $this->canViewRestrictedDocs(), fn ($articles) => $articles->where('is_restricted', false));
            });

        $module = $this->moduleSlug
            ? (clone $modules)->where('slug', $this->moduleSlug)->first()
            : null;

        $module ??= (clone $modules)->orderBy('sort_order')->orderBy('name')->first();

        abort_unless($module, 404);

        $this->selectedModuleId = $module->id;
        $this->moduleSlug = $module->slug;

        if (filled($this->articleSlug)) {
            $article = $this->visibleArticlesQuery()
                ->where('module_id', $module->id)
                ->where('slug', $this->articleSlug)
                ->first();

            abort_unless($article, 404);

            $this->selectedArticleId = $article->id;
        }
    }

    /** @return array<NavigationItem> */
    public function getSubNavigation(): array
    {
        $items = [
            NavigationItem::make('All docs')
                ->icon(Heroicon::OutlinedBookOpen)
                ->url(static::getUrl(['module' => 'all'], panel: 'admin'))
                ->isActiveWhen(fn (): bool => $this->moduleSlug === 'all' || $this->returnToAllDocs),
        ];

        $modules = SystemDocModule::query()
            ->whereHas('articles', function ($query): void {
                $query->where('is_published', true)
                    ->when(! $this->canViewRestrictedDocs(), fn ($articles) => $articles->where('is_restricted', false));
            })
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(fn (SystemDocModule $module): NavigationItem => NavigationItem::make($module->name)
                ->icon(Heroicon::OutlinedFolder)
                ->url(static::getUrl(['module' => $module->slug], panel: 'admin'))
                ->isActiveWhen(fn (): bool => ! $this->returnToAllDocs && $this->selectedModuleId === $module->id));

        return [...$items, ...$modules->all()];
    }

    public function content(Schema $schema): Schema
    {
        $article = $this->selectedArticleId
            ? $this->visibleArticlesQuery()
                ->whereKey($this->selectedArticleId)
                ->where('module_id', $this->selectedModuleId)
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
        $this->returnToAllDocs = $this->moduleSlug === 'all';

        $article = $this->visibleArticlesQuery()
            ->whereKey($articleId)
            ->when($this->selectedModuleId !== null, fn ($query) => $query->where('module_id', $this->selectedModuleId))
            ->firstOrFail();

        $this->selectedArticleId = $article->id;
        $this->selectedModuleId = $article->module_id;
        $this->moduleSlug = $article->module()->value('slug');
        $this->articleSlug = $article->slug;
    }

    public function backToArticles(): void
    {
        $this->selectedArticleId = null;
        $this->articleSlug = null;

        if ($this->returnToAllDocs) {
            $this->selectedModuleId = null;
            $this->moduleSlug = 'all';
            $this->returnToAllDocs = false;
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    protected function getViewData(): array
    {
        $selectedModule = $this->selectedModuleId
            ? SystemDocModule::query()->find($this->selectedModuleId)
            : null;

        $isAllDocs = $this->moduleSlug === 'all' && $this->selectedArticleId === null;

        $articlesQuery = $isAllDocs
            ? $this->visibleArticlesQuery()
                ->with(['module', 'author'])
                ->orderBy(SystemDocModule::query()
                    ->select('sort_order')
                    ->whereColumn('system_doc_modules.id', 'system_docs.module_id'))
                ->orderBy(SystemDocModule::query()
                    ->select('name')
                    ->whereColumn('system_doc_modules.id', 'system_docs.module_id'))
                ->orderBy('sort_order')
                ->orderBy('title')
            : ($selectedModule
                ? $selectedModule->articles()
                    ->with('author')
                    ->where('is_published', true)
                    ->when(! $this->canViewRestrictedDocs(), fn ($query) => $query->where('is_restricted', false))
                : SystemDoc::query()->whereRaw('1 = 0'));

        $articles = $articlesQuery
            ->when(filled($this->search), fn ($query) => $query->where('title', 'like', '%' . trim($this->search) . '%'))
            ->paginate(10);

        $selectedArticle = $this->selectedArticleId
            ? $this->visibleArticlesQuery()
                ->with(['module', 'author'])
                ->whereKey($this->selectedArticleId)
                ->first()
            : null;

        if ($selectedArticle) {
            $selectedModule = $selectedArticle->module;
        }

        return compact('selectedModule', 'articles', 'selectedArticle', 'isAllDocs');
    }
}
