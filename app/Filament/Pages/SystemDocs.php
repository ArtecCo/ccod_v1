<?php

namespace App\Filament\Pages;

use App\Models\SystemDoc;
use App\Models\SystemDocModule;
use Filament\Pages\Page;
use Illuminate\Support\Str;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\AdvancedRichContentRenderer;

class SystemDocs extends Page
{
    protected static ?string $slug = 'system-docs-library';
    protected static bool $shouldRegisterNavigation = false;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-book-open';
    protected string $view = 'filament.pages.system-docs';

    public ?int $selectedModuleId = null;
    public ?int $selectedArticleId = null;

    public function mount(): void
    {
        $module = SystemDocModule::query()
            ->whereHas('articles', fn ($query) => $query->where('is_published', true))
            ->orderBy('sort_order')->first();

        $this->selectedModuleId = $module?->id;
        $requestedArticle = request()->integer('article');

        if ($requestedArticle && $module) {
            $article = SystemDoc::query()->whereKey($requestedArticle)
                ->where('module_id', $module->id)->where('is_published', true)->first();
            $this->selectedArticleId = $article?->id;
        }
    }

    public function selectModule(int $moduleId): void
    {
        $module = SystemDocModule::query()->whereKey($moduleId)
            ->whereHas('articles', fn ($query) => $query->where('is_published', true))
            ->firstOrFail();

        $this->selectedModuleId = $module->id;
        $this->selectedArticleId = null;
    }

    public function selectArticle(int $articleId): void
    {
        $article = SystemDoc::query()->whereKey($articleId)
            ->where('module_id', $this->selectedModuleId)->where('is_published', true)->firstOrFail();

        $this->selectedArticleId = $article->id;
    }

    public function backToArticles(): void
    {
        $this->selectedArticleId = null;
    }

    protected function getViewData(): array
    {
        $modules = SystemDocModule::query()
            ->whereHas('articles', fn ($query) => $query->where('is_published', true))
            ->withCount(['articles as published_articles_count' => fn ($query) => $query->where('is_published', true)])
            ->orderBy('sort_order')->orderBy('name')->get();

        $selectedModule = $modules->firstWhere('id', $this->selectedModuleId) ?? $modules->first();
        $articles = $selectedModule
            ? $selectedModule->articles()->where('is_published', true)->orderBy('sort_order')->orderBy('title')->get()
            : collect();

        $selectedArticle = $this->selectedArticleId ? $articles->firstWhere('id', $this->selectedArticleId) : null;
        $articleContent = '';

        if ($selectedArticle && filled($selectedArticle->content)) {
            $articleContent = preg_match('/<\/?[a-z][^>]*>/i', $selectedArticle->content)
                ? AdvancedRichContentRenderer::make($selectedArticle->content)
                    ->fileAttachmentsDisk('public')->fileAttachmentsVisibility('public')->toHtml()
                : Str::markdown($selectedArticle->content, ['max_nesting_level' => 100]);
        }

        return compact('modules', 'selectedModule', 'articles', 'selectedArticle', 'articleContent');
    }
}
