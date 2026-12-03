<x-filament-panels::page>
    <div class="system-docs-shell">
        <aside class="system-docs-sidebar">
            <div class="system-docs-sidebar-heading">
                <span class="system-docs-eyebrow">CCOD KNOWLEDGE BASE</span>
                <h2>System Docs</h2>
                <p>Browse application and module documentation.</p>
            </div>
            <div class="system-docs-module-list">
                @forelse ($modules as $module)
                    <button type="button" wire:click="selectModule({{ $module->id }})"
                        @class(['system-docs-module', 'is-active' => $selectedModule?->id === $module->id])>
                        <span class="system-docs-module-icon"><x-heroicon-o-cube class="w-4 h-4" /></span>
                        <span class="system-docs-module-label">{{ $module->name }}</span>
                        <span class="system-docs-module-count">{{ $module->published_articles_count }}</span>
                    </button>
                @empty
                    <p class="system-docs-empty">No documentation modules have been published yet.</p>
                @endforelse
            </div>
        </aside>

        <main class="system-docs-main">
            @if ($selectedArticle)
                <div class="system-docs-article-toolbar">
                    <button type="button" wire:click="backToArticles" class="system-docs-back">
                        <x-heroicon-o-arrow-left class="w-4 h-4" />
                        <span>Back to {{ $selectedModule->name }}</span>
                    </button>
                    <a href="{{ route('system-docs.pdf', $selectedArticle) }}" target="_blank" rel="noopener" class="system-docs-export">
                        <x-heroicon-o-arrow-down-tray class="w-4 h-4" /><span>Export PDF</span>
                    </a>
                </div>
                <article class="system-docs-article">
                    <div class="system-docs-breadcrumb">
                        <span>{{ $selectedModule->name }}</span><x-heroicon-o-chevron-right class="w-3 h-3" />
                        <span>{{ $selectedArticle->title }}</span>
                    </div>
                    <h1>{{ $selectedArticle->title }}</h1>
                    <div class="system-docs-meta">
                        @if ($selectedArticle->author?->name)
                            <span>Updated by {{ $selectedArticle->author->name }}</span><span>·</span>
                        @endif
                        <span>Last updated {{ $selectedArticle->updated_at?->format('d M Y') }}</span>
                    </div>
                    <div class="system-docs-content fi-prose max-w-none">{!! $articleContent !!}</div>
                </article>
            @else
                <div class="system-docs-list-heading">
                    <span class="system-docs-eyebrow">MODULE</span>
                    <h1>{{ $selectedModule?->name ?? 'System documentation' }}</h1>
                    <p>{{ $selectedModule?->description ?: 'Select an article to explore this part of CCOD.' }}</p>
                </div>
                <div class="system-docs-article-list">
                    @forelse ($articles as $article)
                        <button type="button" wire:click="selectArticle({{ $article->id }})" class="system-docs-article-card">
                            <span class="system-docs-article-card-icon"><x-heroicon-o-document-text class="w-5 h-5" /></span>
                            <span class="system-docs-article-card-body"><strong>{{ $article->title }}</strong><small>Open article</small></span>
                            <x-heroicon-o-chevron-right class="system-docs-article-card-arrow w-4 h-4" />
                        </button>
                    @empty
                        <div class="system-docs-empty-state">
                            <x-heroicon-o-book-open class="w-8 h-8" />
                            <strong>No articles in this module yet</strong><span>Published articles will appear here.</span>
                        </div>
                    @endforelse
                </div>
            @endif
        </main>
    </div>
    <style>
        .system-docs-shell{display:grid;grid-template-columns:17rem minmax(0,1fr);min-height:calc(100vh - 10rem);overflow:hidden;border:1px solid rgb(148 163 184 / .22);border-radius:1rem;background:var(--fi-main-bg)}
        .system-docs-sidebar{padding:1.35rem .9rem;border-right:1px solid rgb(148 163 184 / .22);background:var(--fi-sidebar-bg)}
        .system-docs-sidebar-heading{padding:.3rem .55rem 1.2rem}
        .system-docs-eyebrow{display:block;font-size:.65rem;font-weight:750;letter-spacing:.13em;color:var(--primary-600);text-transform:uppercase}
        .system-docs-sidebar-heading h2{margin:.45rem 0;font-size:1.25rem;font-weight:750;letter-spacing:-.035em;color:var(--fi-color)}
        .system-docs-sidebar-heading p,.system-docs-list-heading p{font-size:.82rem;color:var(--fi-muted-color);line-height:1.55}
        .system-docs-module-list{display:grid;gap:.25rem}
        .system-docs-module{display:flex;align-items:center;gap:.65rem;width:100%;padding:.65rem .6rem;border:1px solid transparent;border-radius:.65rem;text-align:left;color:var(--fi-color);transition:background .15s,border-color .15s}
        .system-docs-module:hover{background:rgb(148 163 184 / .09)}
        .system-docs-module.is-active{background:var(--primary-50);border-color:var(--primary-200);color:var(--primary-800)}
        .dark .system-docs-module.is-active{background:rgb(var(--primary-400)/.12);border-color:rgb(var(--primary-400)/.25);color:var(--primary-300)}
        .system-docs-module-icon{display:grid;place-items:center;flex:none}
        .system-docs-module-label{flex:1;min-width:0;font-size:.82rem;font-weight:600}
        .system-docs-module-count{font-size:.68rem;color:var(--fi-muted-color)}
        .system-docs-main{min-width:0;padding:clamp(1.25rem,3vw,2.75rem)}
        .system-docs-list-heading{max-width:52rem;margin:0 auto 1.5rem}
        .system-docs-list-heading h1,.system-docs-article h1{margin:.45rem 0 .5rem;font-size:clamp(1.6rem,3vw,2.25rem);font-weight:780;letter-spacing:-.045em;color:var(--fi-color)}
        .system-docs-article-list{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,19rem),1fr));gap:.75rem;max-width:65rem;margin:0 auto}
        .system-docs-article-card{display:flex;align-items:center;gap:.85rem;min-height:5rem;padding:1rem;border:1px solid rgb(148 163 184 / .25);border-radius:.8rem;text-align:left;background:var(--fi-section-bg);color:var(--fi-color);transition:transform .15s,border-color .15s,box-shadow .15s}
        .system-docs-article-card:hover{transform:translateY(-2px);border-color:var(--primary-400);box-shadow:0 8px 24px rgb(15 23 42 / .07)}
        .system-docs-article-card-icon{display:grid;place-items:center;width:2.5rem;height:2.5rem;flex:none;border-radius:.7rem;background:var(--primary-50);color:var(--primary-700)}
        .dark .system-docs-article-card-icon{background:rgb(var(--primary-400)/.12);color:var(--primary-300)}
        .system-docs-article-card-body{display:grid;gap:.25rem;flex:1;min-width:0}
        .system-docs-article-card-body strong{font-size:.88rem;font-weight:680}
        .system-docs-article-card-body small{font-size:.72rem;color:var(--fi-muted-color)}
        .system-docs-article-card-arrow{color:var(--fi-muted-color)}
        .system-docs-article-toolbar{display:flex;align-items:center;justify-content:space-between;gap:1rem;margin:0 auto 1.5rem;max-width:58rem}
        .system-docs-back,.system-docs-export{display:inline-flex;align-items:center;gap:.45rem;font-size:.8rem;font-weight:650}
        .system-docs-back{color:var(--fi-muted-color)}
        .system-docs-export{padding:.6rem .85rem;border-radius:.6rem;background:var(--primary-600);color:white}
        .system-docs-export:hover{background:var(--primary-700);color:white}
        .system-docs-article{max-width:58rem;margin:0 auto}
        .system-docs-breadcrumb{display:flex;align-items:center;gap:.45rem;font-size:.72rem;color:var(--fi-muted-color)}
        .system-docs-meta{display:flex;gap:.45rem;align-items:center;font-size:.75rem;color:var(--fi-muted-color);padding-bottom:1.4rem;border-bottom:1px solid rgb(148 163 184 / .22)}
        .system-docs-content{padding-top:1.5rem;line-height:1.75}
        .system-docs-empty,.system-docs-empty-state{padding:1rem;color:var(--fi-muted-color);font-size:.8rem}
        .system-docs-empty-state{display:grid;justify-items:center;gap:.5rem;padding:3rem 1rem;border:1px dashed rgb(148 163 184 / .35);border-radius:.8rem}
        .system-docs-empty-state strong{color:var(--fi-color)}
        @media(max-width:800px){.system-docs-shell{grid-template-columns:1fr}.system-docs-sidebar{border-right:0;border-bottom:1px solid rgb(148 163 184 / .22);padding:.9rem}.system-docs-module-list{display:flex;overflow-x:auto;padding-bottom:.2rem}.system-docs-module{width:auto;flex:none}.system-docs-module-label{white-space:nowrap}.system-docs-module-count{display:none}.system-docs-main{padding:1.1rem}.system-docs-article-toolbar{align-items:flex-start}}
    </style>
</x-filament-panels::page>
