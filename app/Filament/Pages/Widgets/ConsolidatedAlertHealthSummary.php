<?php

declare(strict_types=1);

namespace App\Filament\Pages\Widgets;

use App\Models\User;
use App\Services\ConsolidatedAlertAggregationService;
use Filament\Widgets\Widget;
use Livewire\Attributes\Url;

class ConsolidatedAlertHealthSummary extends Widget
{
    #[Url(as: 'scope', history: true)]
    public string $filter = 'all';

    protected static string $view = 'filament.pages.widgets.consolidated-alert-health-summary';

    protected static bool $isLazy = true;

    protected ?string $pollingInterval = '10s';

    protected int | string | array $columnSpan = 'full';

    protected function getViewData(): array
    {
        $user = auth()->guard('web')->user();
        abort_unless($user instanceof User, 403);

        return app(ConsolidatedAlertAggregationService::class)
            ->summarize($user, (string) $this->filter);
    }
}
