<?php

namespace App\Filament\Pages\Legal;

use App\Models\LegalPage;
use Filament\Pages\Page;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Kisame76\FilamentAdvancedRichEditor\Infolists\Components\AdvancedRichEntry;

class Legal extends Page
{

    protected static ?string $navigationLabel = 'Legal';
    protected static ?string $title = 'Legal';
    protected static ?string $slug = 'legal';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-scale';

    protected string $view = 'filament.pages.legal.view';

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public static function canAccess(): bool
    {
        return auth()->guard('web')->check()
            || (auth()->guard('developers')->check()
                && auth()->guard('developers')->user()?->is_active === true);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('Legal documents')
                ->tabs([
                    Tab::make('Licenses')
                        ->schema([
                            AdvancedRichEntry::make('licenses')
                                ->hiddenLabel()
                                ->state(fn () => LegalPage::query()->where('slug', 'licenses')->value('content') ?? '')
                                ->columnSpanFull()
                                ->extraAttributes(['class' => 'fi-prose documentation-article-content w-full max-w-none overflow-x-auto']),
                        ]),
                    Tab::make('Privacy Policy')
                        ->schema([
                            AdvancedRichEntry::make('privacy_policy')
                                ->hiddenLabel()
                                ->state(fn () => LegalPage::query()->where('slug', 'privacy-policy')->value('content') ?? '')
                                ->columnSpanFull()
                                ->extraAttributes(['class' => 'fi-prose documentation-article-content w-full max-w-none overflow-x-auto']),
                        ]),
                    Tab::make('Terms & Conditions')
                        ->schema([
                            AdvancedRichEntry::make('terms_and_conditions')
                                ->hiddenLabel()
                                ->state(fn () => LegalPage::query()->where('slug', 'terms-and-conditions')->value('content') ?? '')
                                ->columnSpanFull()
                                ->extraAttributes(['class' => 'fi-prose documentation-article-content w-full max-w-none overflow-x-auto']),
                        ]),
                ])
                ->columnSpanFull(),
        ]);
    }
}
