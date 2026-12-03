<x-filament-panels::page>
    @if ($selectedArticle)
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <x-filament::button color="gray" icon="heroicon-o-arrow-left" outlined wire:click="backToArticles">
                Back to articles
            </x-filament::button>
            <x-filament::button tag="a" :href="route('system-docs.pdf', $selectedArticle)" target="_blank" rel="noopener" icon="heroicon-o-arrow-down-tray">
                Export PDF
            </x-filament::button>
        </div>

        <div class="mb-4">
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                {{ $selectedModule->name }}
                @if ($selectedArticle->author?->name)
                    · Updated by {{ $selectedArticle->author->name }}
                @endif
                · {{ $selectedArticle->updated_at?->format('d M Y') }}
            </p>
        </div>

        <x-filament::section>
            <x-slot name="heading">
                <h1 style="font-size: 2rem; line-height: 1.2; font-weight: 700;">
                    {{ $selectedArticle->title }}
                </h1>
            </x-slot>

            {{ $this->content }}
        </x-filament::section>
    @elseif ($selectedModule)
        <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
            <div class="flex items-start gap-3">
                <x-filament::icon icon="heroicon-o-folder-open" class="mt-1 h-6 w-6 text-gray-500 dark:text-gray-400" />
                <div>
                    <h2 class="text-lg font-semibold text-gray-950 dark:text-white">
                        {{ $selectedModule->name }}
                    </h2>
                    @if (filled($selectedModule->description))
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                            {{ $selectedModule->description }}
                        </p>
                    @else
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                            Select an article to read.
                        </p>
                    @endif
                </div>
            </div>
            <x-filament::badge color="gray">
                {{ $articles->count() }} {{ \Illuminate\Support\Str::plural('article', $articles->count()) }}
            </x-filament::badge>
        </div>

        @if ($articles->isNotEmpty())
            <div class="flex flex-col gap-3">
                @foreach ($articles as $article)
                    <x-filament::section>
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex min-w-0 items-start gap-3">
                                <x-filament::icon icon="heroicon-o-document-text" class="mt-1 h-5 w-5 shrink-0 text-gray-400" />
                                <div class="min-w-0">
                                    <div class="font-medium text-gray-950 dark:text-white">
                                        {{ $article->title }}
                                    </div>
                                    <div class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                        Updated {{ $article->updated_at?->format('d M Y') }}
                                    </div>
                                </div>
                            </div>
                            <x-filament::button color="gray" size="sm" outlined icon="heroicon-o-arrow-right" wire:click="selectArticle({{ $article->id }})">
                                Read article
                            </x-filament::button>
                        </div>
                    </x-filament::section>
                @endforeach
            </div>
        @else
            <x-filament::empty-state icon="heroicon-o-document-text">
                <x-slot name="heading">No articles in this module</x-slot>
                <x-slot name="description">Published articles will appear here when available.</x-slot>
            </x-filament::empty-state>
        @endif
    @else
        <x-filament::empty-state icon="heroicon-o-book-open">
            <x-slot name="heading">No documentation available</x-slot>
            <x-slot name="description">Published modules and their articles will appear here.</x-slot>
        </x-filament::empty-state>
    @endif
</x-filament-panels::page>
