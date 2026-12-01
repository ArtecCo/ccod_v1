<?php

declare(strict_types=1);

namespace App\Filament\Pages\Widgets;

use App\Models\AzureAlert;
use App\Models\AzureBudget;
use App\Models\AzureCostForecast;
use App\Models\AzureSecurityAssessment;
use App\Models\AzureSecurityScore;
use App\Models\AzureSubscription;
use App\Models\AzureSubscriptionCost;
use App\Models\BillingResource;
use App\Models\User;
use App\Services\AccessAuthorizationService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Livewire\Attributes\Reactive;
use Livewire\Attributes\Url;

class ConsolidatedDashboardStats extends BaseWidget
{
    #[Url(as: 'scope', history: true)]
    public string $filter = 'all';

    #[Reactive]
    public string $activeTab = 'overview';

    protected static bool $isLazy = true;
    protected ?string $pollingInterval = '10s';
    protected int | array | null $columns = 7;

    protected function getColumns(): int | array | null
    {
        return match ($this->activeTab) {
            'cost' => 5,
            'security' => 6,
            'alerts' => 3,
            'resources' => 1,
            default => 3,
        };
    }

    protected function getStats(): array
    {
        $user = auth()->guard('web')->user();
        abort_unless($user instanceof User, 403);

        $authorization = app(AccessAuthorizationService::class);
        $subscriptions = $authorization->accessibleSubscriptionQuery($user);

        if (preg_match('/^project:(\d+)$/', $this->filter, $matches) === 1) {
            $subscriptions->whereHas('projects', fn ($query) => $query->whereKey((int) $matches[1]));
        } elseif (preg_match('/^business_unit:(\d+)$/', $this->filter, $matches) === 1) {
            $subscriptions->whereHas('projects', fn ($query) => $query->where('business_unit_id', (int) $matches[1]));
        } elseif ($this->filter !== 'all') {
            abort(403);
        }

        $models = $subscriptions->get();
        $idsFor = fn (string $permission): array => $models
            ->filter(fn (AzureSubscription $subscription): bool => $authorization->hasPermission($user, $permission, $subscription))
            ->pluck('subscription_id')->values()->all();

        if ($this->activeTab === 'cost') {
            $ids = $idsFor('cost.view');
            $currentMonth = now()->startOfMonth();
            $historyStart = $currentMonth->copy()->subMonths(11);

            // Aggregate the authorized subscriptions in SQL, bounded to 12 months.
            $costRows = AzureSubscriptionCost::query()
                ->whereIn('subscription_id', $ids)
                ->where('granularity', 'monthly')
                ->whereBetween('period_start', [$historyStart->toDateString(), $currentMonth->toDateString()])
                ->selectRaw('period_start, currency, SUM(amount) AS total')
                ->groupBy('period_start', 'currency')
                ->orderBy('period_start')
                ->get();

            // Ignore null currency values from zero-usage month records. They
            // must not invalidate otherwise consistent historical cost data.
            // Known amounts in different currencies are still never combined.
            $costCurrencies = $costRows->pluck('currency')->filter()->unique()->values();
            $currency = $costCurrencies->count() === 1
                ? (string) $costCurrencies->first()
                : null;

            $monthlyTotals = $currency !== null
                ? $costRows
                    ->groupBy(fn ($row): string => $row->period_start->format('Y-m'))
                    ->map(function ($rows) use ($currency): ?float {
                        $matchingRows = $rows->filter(fn ($row): bool => $row->currency === $currency);
                        $hasUnknownNonZeroAmount = $rows->contains(
                            fn ($row): bool => $row->currency === null && (float) $row->total !== 0.0,
                        );

                        if ($hasUnknownNonZeroAmount) {
                            return null;
                        }

                        // A zero-cost month can legitimately have no currency
                        // from Azure; use the established reporting currency.
                        return $matchingRows->isEmpty()
                            ? 0.0
                            : (float) $matchingRows->sum('total');
                    })
                    ->filter(fn ($total): bool => $total !== null)
                : collect();

            $currentKey = $currentMonth->format('Y-m');
            $previousKey = $currentMonth->copy()->subMonth()->format('Y-m');
            $current = $monthlyTotals->has($currentKey) ? $monthlyTotals->get($currentKey) : null;
            $previous = $monthlyTotals->has($previousKey) ? $monthlyTotals->get($previousKey) : null;
            $difference = $current !== null && $previous !== null ? $current - $previous : null;
            $differencePercent = $difference !== null && $previous != 0.0
                ? ($difference / abs($previous)) * 100
                : null;

            $labels = [];
            $sparkline = [];
            for ($month = $historyStart->copy(); $month->lte($currentMonth); $month->addMonth()) {
                $key = $month->format('Y-m');
                $labels[] = $month->format('M');
                $sparkline[] = $monthlyTotals->has($key) ? $monthlyTotals->get($key) : null;
            }

            $budgetRows = AzureBudget::query()
                ->whereIn('subscription_id', $ids)
                ->get(['amount', 'currency']);
            $budgetCurrencies = $budgetRows->pluck('currency')->unique();
            $budgetCurrency = $budgetCurrencies->count() === 1 && $budgetCurrencies->first() !== null
                ? (string) $budgetCurrencies->first()
                : null;
            $budget = $budgetCurrency !== null
                ? (float) $budgetRows->sum(fn (AzureBudget $row): float => (float) $row->amount)
                : null;

            // Utilization is based on the current month's actual cost and only
            // shown when the budget and actual cost share one known currency.
            $budgetUtilization = $budget !== null
                && $budget > 0
                && $current !== null
                && $currency !== null
                && $currency === $budgetCurrency
                    ? ($current / $budget) * 100
                    : null;

            // A forecast is valid only for the month in which Azure fetched it.
            // This prevents November's last forecast being presented as December's.
            $forecastRows = AzureCostForecast::query()
                ->whereIn('subscription_id', $ids)
                ->whereDate('fetched_at', '>=', $currentMonth->toDateString())
                ->get(['forecast_amount', 'currency']);
            $forecastCurrencies = $forecastRows->pluck('currency')->unique();
            $forecastCurrency = $forecastCurrencies->count() === 1 && $forecastCurrencies->first() !== null
                ? (string) $forecastCurrencies->first()
                : null;
            $currentMonthRows = $costRows->filter(
                fn ($row): bool => $row->period_start->format('Y-m') === $currentKey,
            );
            $forecastCanUseCurrentActual = $current !== null && $currency === $forecastCurrency;
            $forecastCanUseZeroActual = $current === null
                && $currentMonthRows->isEmpty()
                && ($currency === null || $currency === $forecastCurrency);
            $forecast = $forecastCurrency !== null
                && ($forecastCanUseCurrentActual || $forecastCanUseZeroActual)
                ? ($current ?? 0.0) + (float) $forecastRows->sum(fn ($row): float => (float) $row->forecast_amount)
                : null;

            $trendColor = $difference === null ? 'gray' : ($difference > 0 ? 'danger' : ($difference < 0 ? 'success' : 'primary'));
            $mtdStat = Stat::make('MTD Cost', $current === null || $currency === null
                    ? '—'
                    : $currency . ' ' . number_format($current, 2))
                ->icon('heroicon-o-banknotes')
                ->color($trendColor);

            if (count(array_filter($sparkline, fn ($value): bool => $value !== null)) >= 2 && $currency !== null) {
                $mtdStat = $mtdStat->chart($sparkline)->chartColor($trendColor);
            }

            if ($differencePercent !== null) {
                $mtdStat = $mtdStat
                    ->description(($differencePercent > 0 ? '+' : '') . number_format($differencePercent, 1) . '% vs previous month')
                    ->descriptionIcon($difference > 0
                        ? 'heroicon-m-arrow-trending-up'
                        : ($difference < 0 ? 'heroicon-m-arrow-trending-down' : 'heroicon-m-minus'))
                    ->descriptionColor($trendColor);
            } else {
                $mtdStat = $mtdStat->description('Previous month unavailable');
            }

            // Evaluate current-month actual cost against active monthly budgets.
            // A subscription is counted once, and unknown/mismatched currencies
            // are excluded rather than treated as zero or converted implicitly.
            $mtdBySubscription = AzureSubscriptionCost::query()
                ->whereIn('subscription_id', $ids)
                ->where('granularity', 'monthly')
                ->whereDate('period_start', $currentMonth->toDateString())
                ->get(['subscription_id', 'amount', 'currency'])
                ->keyBy('subscription_id');

            $monthlyBudgets = AzureBudget::query()
                ->whereIn('subscription_id', $ids)
                ->whereRaw('UPPER(time_grain) = ?', ['MONTHLY'])
                ->where('amount', '>', 0)
                ->where(function ($query): void {
                    $query->whereNull('start_date')->orWhereDate('start_date', '<=', today());
                })
                ->where(function ($query): void {
                    $query->whereNull('end_date')->orWhereDate('end_date', '>=', today());
                })
                ->get(['subscription_id', 'budget_name', 'amount', 'currency']);

            $budgetEligibleSubscriptionIds = $monthlyBudgets->pluck('subscription_id')->unique();
            $evaluatedSubscriptionIds = $budgetEligibleSubscriptionIds->filter(
                fn ($subscriptionId): bool => isset($mtdBySubscription[$subscriptionId])
                    && (
                        filled($mtdBySubscription[$subscriptionId]->currency)
                        || (float) $mtdBySubscription[$subscriptionId]->amount === 0.0
                    ),
            )->values();

            $overBudgetSubscriptionIds = $monthlyBudgets
                ->filter(function (AzureBudget $budget) use ($mtdBySubscription): bool {
                    $cost = $mtdBySubscription[$budget->subscription_id] ?? null;
                    return $cost !== null
                        && filled($budget->currency)
                        && (
                            (filled($cost->currency)
                                && strtoupper((string) $cost->currency) === strtoupper((string) $budget->currency))
                            || (! filled($cost->currency) && (float) $cost->amount === 0.0)
                        )
                        && (float) $cost->amount > (float) $budget->amount;
                })
                ->pluck('subscription_id')
                ->unique()
                ->values();

            return [
                $mtdStat,
                Stat::make('Budget', $budget === null || $budgetCurrency === null
                        ? '—'
                        : $budgetCurrency . ' ' . number_format($budget, 2))
                    ->description($budgetUtilization === null
                        ? 'Utilization unavailable'
                        : number_format($budgetUtilization, 1) . '% utilized')
                    ->icon('heroicon-o-wallet')->color('primary'),
                Stat::make('Forecast', $forecast === null || $forecastCurrency === null
                        ? '—'
                        : $forecastCurrency . ' ' . number_format($forecast, 2))
                    ->description('For ' . $currentMonth->format('M Y'))
                    ->icon('heroicon-o-chart-bar')->color('primary'),
                Stat::make('MoM Difference', $difference === null || $currency === null
                        ? '—'
                        : (($difference > 0 ? '+' : ($difference < 0 ? '-' : '')) . $currency . ' ' . number_format(abs($difference), 2)))
                    ->description($differencePercent === null
                        ? 'Previous month unavailable'
                        : (($differencePercent > 0 ? '+' : '') . number_format($differencePercent, 1) . '% vs previous month total'))
                    ->descriptionColor($trendColor)->color($trendColor)->icon('heroicon-o-arrow-trending-up'),
                Stat::make(
                    'Subscriptions over budget',
                    $evaluatedSubscriptionIds->isEmpty() ? '—' : (string) $overBudgetSubscriptionIds->count(),
                )
                    ->description($evaluatedSubscriptionIds->isEmpty()
                        ? 'Awaiting current-month cost data'
                        : 'Based on ' . $evaluatedSubscriptionIds->count() . ' subscriptions with current-month cost data')
                    ->icon('heroicon-o-exclamation-triangle')
                    ->color($evaluatedSubscriptionIds->isEmpty()
                        ? 'gray'
                        : ($overBudgetSubscriptionIds->isNotEmpty() ? 'danger' : 'success')),
            ];
        }

        if ($this->activeTab === 'security') {
            $ids = $idsFor('security.view');
            $latestScores = AzureSecurityScore::query()->whereIn('subscription_id', $ids)
                ->whereIn('id', function ($query) use ($ids): void {
                    $query->selectRaw('MAX(id)')->from('azure_security_scores')
                        ->whereIn('subscription_id', $ids)->groupBy('subscription_id');
                })->get(['subscription_id', 'percentage_score']);
            $average = $latestScores->isNotEmpty()
                ? $latestScores->avg(fn ($score): float => (float) $score->percentage_score)
                : null;
            $high = AzureSecurityAssessment::query()->whereIn('subscription_id', $ids)
                ->where('state', 'Unhealthy')->where('severity', 'High')->count();
            $low = $latestScores->filter(fn ($score): bool => (float) $score->percentage_score < 80)->count();
            $scoreSyncedAt = DB::table('subscription_module_syncs')
                ->where('module', 'security_scores')->whereIn('subscription_id', $ids)->max('last_successful_at');
            $recommendationsSyncedAt = DB::table('subscription_module_syncs')
                ->where('module', 'security')->whereIn('subscription_id', $ids)->max('last_successful_at');
            $formatSyncTime = fn ($value): string => $value !== null
                ? Carbon::parse($value)->setTimezone(config('app.timezone'))->format('d M Y, H:i')
                : '—';

            return [
                Stat::make('Average Security Score', $average === null ? '—' : number_format($average, 2) . '%')
                    ->icon('heroicon-o-shield-check')->color($average !== null && $average < 80 ? 'danger' : 'success'),
                Stat::make('Subscriptions Below 80%', (string) $low)->icon('heroicon-o-exclamation-triangle')->color($low > 0 ? 'danger' : 'success'),
                Stat::make('High Severity Recommendations', (string) $high)->icon('heroicon-o-shield-exclamation')->color($high > 0 ? 'danger' : 'success'),
                Stat::make('Subscriptions with Score', (string) $latestScores->count())->icon('heroicon-o-cloud')->color('gray'),
                Stat::make('Last Security Score Sync', $formatSyncTime($scoreSyncedAt))->icon('heroicon-o-clock')->color('gray'),
                Stat::make('Last Recommendations Sync', $formatSyncTime($recommendationsSyncedAt))->icon('heroicon-o-clock')->color('gray'),
            ];
        }

        if ($this->activeTab === 'alerts') {
            $ids = $idsFor('alerts.view');
            $counts = AzureAlert::query()->whereIn('subscription_id', $ids)
                ->whereIn('severity', ['Sev0', 'Sev1'])
                ->selectRaw('SUM(CASE WHEN severity = ? THEN 1 ELSE 0 END) AS sev0, SUM(CASE WHEN severity = ? THEN 1 ELSE 0 END) AS sev1',
                    ['Sev0', 'Sev1'])->first();
            $alertsSyncedAt = DB::table('subscription_module_syncs')
                ->where('module', 'alerts')->whereIn('subscription_id', $ids)->max('last_successful_at');
            $lastAlertsSync = $alertsSyncedAt !== null
                ? Carbon::parse($alertsSyncedAt)->setTimezone(config('app.timezone'))->format('d M Y, H:i')
                : '—';

            return [
                Stat::make('Sev 0 Alerts', number_format((int) ($counts?->sev0 ?? 0)))
                    ->icon('heroicon-o-exclamation-triangle')->color('danger'),
                Stat::make('Sev 1 Alerts', number_format((int) ($counts?->sev1 ?? 0)))
                    ->icon('heroicon-o-exclamation-triangle')->color('warning'),
                Stat::make('Last Alerts Sync', $lastAlertsSync)->icon('heroicon-o-clock')->color('gray'),
            ];
        }

        if ($this->activeTab === 'resources') {
            $ids = $idsFor('resources.view');
            $count = BillingResource::query()->whereIn('subscription_id', $ids)->count();
            return [Stat::make('Total Resources', number_format($count))->icon('heroicon-o-cube')->color('primary')];
        }

        $subscriptionIds = $models->pluck('subscription_id')->all();
        $alertIds = $idsFor('alerts.view');
        $resourceIds = $idsFor('resources.view');

        return [
            Stat::make('Accessible Subscriptions', number_format(count($subscriptionIds)))->description('Within your access scope')->icon('heroicon-o-cloud')->color('primary'),
            Stat::make('Projects in Scope', number_format($models->flatMap(fn ($subscription) => $subscription->projects)->unique('id')->count()))->description('Matching selected filter')->icon('heroicon-o-rectangle-stack')->color('info'),
            Stat::make('Active Alerts', number_format(AzureAlert::query()->whereIn('subscription_id', $alertIds)->count()))->description('Only subscriptions with alert access')->icon('heroicon-o-bell-alert')->color('warning'),
            Stat::make('Resources', number_format(BillingResource::query()->whereIn('subscription_id', $resourceIds)->count()))->description('Only subscriptions with resource access')->icon('heroicon-o-cube')->color('gray'),
        ];
    }
}
