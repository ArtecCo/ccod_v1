<x-filament-panels::page>
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        <aside class="lg:col-span-3">
            <x-filament::section
                heading="System Docs"
                description="Browse published documentation by module."
                icon="heroicon-o-book-open"
            >
                <div class="flex flex-col gap-2">
                    @forelse ($modules as $module)
                        <x-filament::button
                            color="{{ $selectedModule?->id === $module->id ? 'primary' : 'gray' }}"
                            :outlined="$selectedModule?->id !== $module->id"
                            icon="heroicon-o-cube"
                            badge-color="gray"
                            class="w-full justify-start"
                            wire:click="selectModule({{ $module->id }})"
                        >
                            {{ $module->name }}
                            <x-slot name="badge">{{ $module->published_articles_count }}</x-slot>
                        </x-filament::button>
                    @empty
                        <x-filament::empty-state icon="heroicon-o-book-open">
                            <x-slot name="heading">No modules published</x-slot>
                            <x-slot name="description">Published documentation modules will appear here.</x-slot>
                        </x-filament::empty-state>
                    @endforelse
                </div>
            </x-filament::section>
        </aside>

        <main class="lg:col-span-9">
            @if ($selectedArticle)
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <x-filament::button
                        color="gray"
                        icon="heroicon-o-arrow-left"
                        outlined
                        wire:click="backToArticles"
                    >
                        Back to {{ $selectedModule->name }}
                    </x-filament::button>

                    <x-filament::button
                        tag="a"
                        :href="route('system-docs.pdf', $selectedArticle)"
                        target="_blank"
                        rel="noopener"
                        icon="heroicon-o-arrow-down-tray"
                    >
                        Export PDF
                    </x-filament::button>
                </div>

                <x-filament::section>
                    <x-slot name="heading">{{ $selectedArticle->title }}</x-slot>
                    <x-slot name="description">
                        {{ $selectedModule->name }}
                        @if ($selectedArticle->author?->name)
                            · Updated by {{ $selectedArticle->author->name }}
                        @endif
                        · {{ $selectedArticle->updated_at?->format('d M Y') }}
                    </x-slot>

                    <div class="prose max-w-none dark:prose-invert">
                        {!! $articleContent !!}
                    </div>
                </x-filament::section>
            @else
                <x-filament::section
                    :heading="$selectedModule?->name ?? 'System documentation'"
                    :description="$selectedModule?->description ?: 'Choose an article below to read the documentation.'"
                    icon="heroicon-o-folder-open"
                >
                    @if ($articles->isNotEmpty())
                        <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                            @foreach ($articles as $article)
                                <x-filament::section>
                                    <div class="flex items-center justify-between gap-3">
                                        <div class="min-w-0">
                                            <div class="font-medium text-gray-950 dark:text-white">
                                                {{ $article->title }}
                                            </div>
                                            <div class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                                Updated {{ $article->updated_at?->format('d M Y') }}
                                            </div>
                                        </div>

                                        <x-filament::button
                                            color="gray"
                                            size="sm"
                                            icon="heroicon-o-arrow-right"
                                            wire:click="selectArticle({{ $article->id }})"
                                        >
                                            Read
                                        </x-filament::button>
                                    </div>
                                </x-filament::section>
                            @endforeach
                        </div>
                    @else
                        <x-filament::empty-state icon="heroicon-o-document-text">
                            <x-slot name="heading">No articles in this module</x-slot>
                            <x-slot name="description">Published articles will appear here when they are available.</x-slot>
                        </x-filament::empty-state>
                    @endif
                </x-filament::section>
            @endif
        </main>
    </div>
</x-filament-panels::page>
