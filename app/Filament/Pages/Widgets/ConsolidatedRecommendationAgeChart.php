<?php

declare(strict_types=1);

namespace App\Filament\Pages\Widgets;

use App\Models\AzureSecurityAssessment;
use App\Models\AzureSubscription;
use App\Models\User;
use App\Services\AccessAuthorizationService;
use Carbon\Carbon;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;
use Livewire\Attributes\Url;

class ConsolidatedRecommendationAgeChart extends ChartWidget
{
    #[Url(as: 'scope', history: true)]
    public ?string $filter = 'all';

    protected ?string $heading = 'Unhealthy Recommendations by Age';
    protected static bool $isLazy = true;
    protected ?string $pollingInterval = '10s';
    protected ?string $maxHeight = '320px';

    protected function getData(): array
    {
        $user = auth()->guard('web')->user();
        abort_unless($user instanceof User, 403);

        $authorization = app(AccessAuthorizationService::class);
        $subscriptions = $authorization->accessibleSubscriptionQuery($user);

        if (preg_match('/^project:(\\d+)$/', $this->filter ?? 'all', $matches) === 1) {
            $subscriptions->whereHas('projects', fn ($query) => $query->whereKey((int) $matches[1]));
        } elseif (preg_match('/^business_unit:(\\d+)$/', $this->filter ?? 'all', $matches) === 1) {
            $subscriptions->whereHas('projects', fn ($query) => $query->where('business_unit_id', (int) $matches[1]));
        } elseif (($this->filter ?? 'all') !== 'all') {
            abort(403);
        }

        $ids = $subscriptions->get()
            ->filter(fn (AzureSubscription $subscription): bool => $authorization->hasPermission($user, 'security.view', $subscription))
            ->pluck('subscription_id')->all();

        $counts = [0, 0, 0, 0, 0];
        $assessments = AzureSecurityAssessment::query()
            ->whereIn('subscription_id', $ids)
            ->where('state', 'Unhealthy')
            ->whereRaw('COALESCE(first_evaluated_at, discovered_at) IS NOT NULL')
            ->get(['first_evaluated_at', 'discovered_at']);

        foreach ($assessments as $assessment) {
            $start = $assessment->first_evaluated_at ?? $assessment->discovered_at;
            $age = max(0, (int) Carbon::parse($start)->diffInDays(now()));
            $bucket = match (true) {
                $age <= 7 => 0,
                $age <= 30 => 1,
                $age <= 60 => 2,
                $age <= 90 => 3,
                default => 4,
            };
            $counts[$bucket]++;
        }

        return [
            'datasets' => [[
                'label' => 'Recommendations',
                'data' => $counts,
            ]],
            'labels' => ['0–7 days', '8–30 days', '31–60 days', '61–90 days', 'Over 90 days'],
        ];
    }

    protected function getOptions(): RawJs
    {
        return RawJs::make(<<<'JS'
            {
                responsive: true,
                maintainAspectRatio: false,
                onClick: (event, elements) => {
                    if (!elements.length) return;
                    Livewire.dispatch('filter-consolidated-recommendations-by-age', {
                        bucket: elements[0].index
                    });
                },
                onHover: (event, elements) => {
                    if (event?.native?.target) {
                        event.native.target.style.cursor = elements.length ? 'pointer' : 'default';
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { precision: 0 },
                        title: { display: true, text: 'Recommendation count' }
                    },
                    x: { title: { display: true, text: 'Age since first evaluation / discovery' } }
                }
            }
        JS);
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
