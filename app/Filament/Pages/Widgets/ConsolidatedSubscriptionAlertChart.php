<?php

declare(strict_types=1);

namespace App\Filament\Pages\Widgets;

use App\Models\User;
use App\Services\ConsolidatedAlertAggregationService;
use Filament\Widgets\ChartWidget;
use Livewire\Attributes\Url;

class ConsolidatedSubscriptionAlertChart extends ChartWidget
{
    #[Url(as: 'scope', history: true)]
    public ?string $filter = 'all';

    protected ?string $pollingInterval = '10s';


    protected static bool $isLazy = true;

    protected function getMaxHeight(): ?string
    {
        $user = auth()->guard('web')->user();
        abort_unless($user instanceof User, 403);

        $count = app(ConsolidatedAlertAggregationService::class)
            ->summarize($user, (string) $this->filter)['subscriptions']
            ->count();

        return max(320, $count * 24) . 'px';
    }

    public function getHeading(): ?string
    {
        return 'Active Alerts by Subscription and Severity';
    }

    protected function getData(): array
    {
        $user = auth()->guard('web')->user();
        abort_unless($user instanceof User, 403);

        $summary = app(ConsolidatedAlertAggregationService::class)
            ->summarize($user, (string) $this->filter);

        $rows = $summary['subscriptions'];
        $severities = ['Sev0', 'Sev1', 'Sev2', 'Sev3', 'Sev4'];

        $colors = [
            'Sev0' => '#dc2626',
            'Sev1' => '#f97316',
            'Sev2' => '#eab308',
            'Sev3' => '#0ea5e9',
            'Sev4' => '#94a3b8',
        ];

        $datasets = [];
        foreach ($severities as $severity) {
            $datasets[] = [
                'label' => $severity,
                'data' => $rows->map(fn (array $row): int => (int) $row['counts'][$severity])->all(),
                'backgroundColor' => $colors[$severity],
                'borderWidth' => 0,
                'borderRadius' => 2,
            ];
        }

        return [
            'datasets' => $datasets,
            'labels' => $rows->pluck('display_name')->all(),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getOptions(): array
    {
        return [
            'indexAxis' => 'y',
            'maintainAspectRatio' => false,
            'responsive' => true,
            'interaction' => [
                'mode' => 'index',
                'intersect' => false,
            ],
            'plugins' => [
                'legend' => [
                    'display' => true,
                    'position' => 'top',
                ],
                'tooltip' => [
                    'enabled' => true,
                ],
            ],
            'scales' => [
                'x' => [
                    'stacked' => true,
                    'beginAtZero' => true,
                    'ticks' => [
                        'precision' => 0,
                    ],
                ],
                'y' => [
                    'stacked' => true,
                    'ticks' => [
                        'autoSkip' => false,
                    ],
                ],
            ],
        ];
    }
}
