<x-filament-panels::page>
    @if ($selectedArticle)
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <x-filament::button
                color="gray"
                size="sm"
                outlined
                icon="heroicon-o-arrow-left"
                wire:click="backToArticles"
            >
                Back to articles
            </x-filament::button>

            <x-filament::button
                color="primary"
                tag="a"
                :href="route('system-docs.pdf', $selectedArticle)"
                target="_blank"
                rel="noopener"
                icon="heroicon-o-arrow-down-tray"
            >
                Export PDF
            </x-filament::button>
        </div>

        <div class="mb-5 flex flex-wrap items-center gap-2">
            <div class="inline-flex items-center gap-2 rounded-md px-2 py-1 text-sm text-gray-600 dark:text-gray-300">
                <x-filament::icon icon="heroicon-o-folder" class="h-4 w-4 text-gray-400" />
                <span class="font-medium">{{ $selectedModule->name }}</span>
            </div>

            @if ($selectedArticle->author?->name)
                <div class="inline-flex items-center gap-2 rounded-md px-2 py-1 text-sm text-gray-600 dark:text-gray-300">
                    <x-filament::icon icon="heroicon-o-user" class="h-4 w-4 text-gray-400" />
                    <span>By {{ $selectedArticle->author->name }}</span>
                </div>
            @endif

            <div class="inline-flex items-center gap-2 rounded-md px-2 py-1 text-sm text-gray-600 dark:text-gray-300">
                <x-filament::icon icon="heroicon-o-calendar" class="h-4 w-4 text-gray-400" />
                <span>{{ $selectedArticle->updated_at?->format('d M Y') }}</span>
            </div>
        </div>

        <x-filament::section>
            <x-slot name="heading">
                <h1 style="font-size: 2rem; line-height: 1.2; font-weight: 700;">
                    {{ $selectedArticle->title }}
                </h1>
            </x-slot>

            {{ $this->content }}
        </x-filament::section>
    @elseif ($selectedModule || $isAllDocs)
        <x-filament::section class="mb-5">
            <div style="display: flex; flex-direction: row; flex-wrap: wrap; align-items: center; justify-content: space-between; column-gap: 2rem; row-gap: 1rem; width: 100%;">
                <div style="display: flex; flex: 1 1 18rem; min-width: 0; align-items: center; gap: 1rem;">
                    <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-full bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                        <x-filament::icon
                            icon="{{ $isAllDocs ? 'heroicon-o-book-open' : 'heroicon-o-folder-open' }}"
                            style="width: 2.25rem; height: 2.25rem;"
                        />
                    </div>
                    <div style="min-width: 0;">
                        <h2 style="margin: 0; font-size: 1.125rem; line-height: 1.75rem; font-weight: 600;">
                            {{ $isAllDocs ? 'All documentation' : $selectedModule->name }}
                        </h2>
                        <p style="margin: 0.35rem 0 0; font-size: 0.875rem; line-height: 1.25rem; color: var(--gray-500);">
                            {{ $isAllDocs ? 'Browse all published articles across the System Docs library.' : (filled($selectedModule->description) ? $selectedModule->description : 'Browse the articles in this module.') }}
                        </p>
                    </div>
                </div>

                <div style="flex: 0 1 24rem; min-width: min(100%, 16rem);">
                    <x-filament::input.wrapper>
                        <x-filament::input
                            type="search"
                            wire:model.live.debounce.300ms="search"
                            placeholder="Search articles..."
                            aria-label="Search articles"
                        />
                    </x-filament::input.wrapper>
                </div>
            </div>
        </x-filament::section>

        @if ($articles->isNotEmpty())
            <div class="flex flex-col gap-3">
                @foreach ($articles as $article)
                    <x-filament::section>
                        <div class="flex flex-wrap items-center justify-between gap-4">
                            <div class="flex min-w-0 items-center gap-4">
                                <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                                    <x-filament::icon
                                        :icon="$article->is_restricted ? 'heroicon-o-lock-closed' : 'heroicon-o-document-text'"
                                        style="width: 1.875rem; height: 1.875rem;"
                                    />
                                </div>
                                <div class="min-w-0">
                                    <h3 class="font-semibold text-gray-950 dark:text-white">
                                        {{ $article->title }}
                                    </h3>
                                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                        @if ($isAllDocs && $article->module)
                                            {{ $article->module->name }} ·
                                        @endif
                                        Updated {{ $article->updated_at?->format('d M Y') }}
                                        @if ($article->author?->name)
                                            · By {{ $article->author->name }}
                                        @endif
                                    </p>
                                </div>
                            </div>

                            <x-filament::button
                                color="primary"
                                size="sm"
                                icon="heroicon-o-arrow-right"
                                wire:click="selectArticle({{ $article->id }})"
                            >
                                Read article
                            </x-filament::button>
                        </div>
                    </x-filament::section>
                @endforeach
            </div>

            {{ $articles->links() }}
        @else
            <x-filament::empty-state icon="heroicon-o-document-text">
                <x-slot name="heading">
                    {{ filled($search) ? 'No matching articles' : ($isAllDocs ? 'No documentation available' : 'No articles in this module') }}
                </x-slot>
                <x-slot name="description">
                    {{ filled($search) ? 'Try a different search term.' : 'Published articles will appear here when available.' }}
                </x-slot>
            </x-filament::empty-state>
        @endif
    @else
        <x-filament::empty-state icon="heroicon-o-book-open">
            <x-slot name="heading">No documentation available</x-slot>
            <x-slot name="description">Published modules and their articles will appear here.</x-slot>
        </x-filament::empty-state>
    @endif
</x-filament-panels::page>
