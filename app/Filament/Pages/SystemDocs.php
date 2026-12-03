<?php

namespace App\Filament\Pages;

use App\Models\SystemDoc;
use App\Models\SystemDocModule;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\AdvancedRichContentRenderer;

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

        $articleContent = '';

        if ($selectedArticle && filled($selectedArticle->content)) {
            $storedContent = $selectedArticle->content;
            $decodedContent = json_decode($storedContent, true);
            $isRichEditorDocument = json_last_error() === JSON_ERROR_NONE
                && is_array($decodedContent)
                && ($decodedContent['type'] ?? null) === 'doc';

            $articleContent = $isRichEditorDocument
                ? AdvancedRichContentRenderer::make($storedContent)
                    ->fileAttachmentsDisk('public')
                    ->fileAttachmentsVisibility('public')
                    ->toHtml()
                : Str::markdown($storedContent, ['max_nesting_level' => 100]);
        }

        return compact('selectedModule', 'articles', 'selectedArticle', 'articleContent');
    }
}
