<?php

declare(strict_types=1);

namespace App\Filament\Pages\Widgets;

use App\Models\AzureBudget;
use App\Models\AzureCostForecast;
use App\Models\AzureSecurityAssessment;
use App\Models\AzureSecurityScore;
use App\Models\AzureSubscription;
use App\Models\AzureSubscriptionCost;
use App\Models\SubscriptionWebUrl;
use App\Models\User;
use App\Services\AccessAuthorizationService;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class ConsolidatedOverviewStats extends BaseWidget
{
    protected static bool $isLazy = true;

    protected ?string $pollingInterval = '10s';

    protected int | array | null $columns = 3;

    protected function getStats(): array
    {
        $user = auth()->guard('web')->user();
        abort_unless($user instanceof User, 403);

        $authorization = app(AccessAuthorizationService::class);
        $subscriptions = $authorization->accessibleSubscriptionQuery($user)->with('businessUnits:id,name')->get();
        $idsFor = fn (string $permission): array => $subscriptions
            ->filter(fn (AzureSubscription $subscription): bool => $authorization->hasPermission($user, $permission, $subscription))
            ->pluck('subscription_id')->values()->all();

        $subscriptionIds = $subscriptions->pluck('subscription_id')->all();
        $projectIds = $subscriptions->flatMap(fn (AzureSubscription $subscription) => $subscription->projects->pluck('id'))
            ->unique()->values();
        $businessUnitIds = $subscriptions->flatMap(function (AzureSubscription $subscription) {
            return $subscription->businessUnits->pluck('id')
                ->merge($subscription->projects->pluck('business_unit_id'));
        })->filter()->unique()->values();

        $securityIds = $idsFor('security.view');
        $latestScores = AzureSecurityScore::query()
            ->whereIn('subscription_id', $securityIds)
            ->whereIn('id', function ($query) use ($securityIds): void {
                $query->selectRaw('MAX(scores.id)')
                    ->from('azure_security_scores as scores')
                    ->whereIn('scores.subscription_id', $securityIds)
                    ->whereRaw('scores.captured_at = (SELECT MAX(latest.captured_at) FROM azure_security_scores AS latest WHERE latest.subscription_id = scores.subscription_id)')
                    ->groupBy('scores.subscription_id');
            })
            ->get(['subscription_id', 'percentage_score']);
        $averageScore = $latestScores->isNotEmpty()
            ? $latestScores->avg(fn (AzureSecurityScore $score): float => (float) $score->percentage_score)
            : null;
        $below80 = $latestScores->filter(fn (AzureSecurityScore $score): bool => (float) $score->percentage_score < 80)->count();

        $recommendationCounts = AzureSecurityAssessment::query()
            ->whereIn('subscription_id', $securityIds)
            ->where('state', 'Unhealthy')
            ->whereIn(DB::raw('LOWER(severity)'), ['critical', 'high'])
            ->selectRaw("SUM(CASE WHEN LOWER(severity) = 'critical' THEN 1 ELSE 0 END) AS critical_count")
            ->selectRaw("SUM(CASE WHEN LOWER(severity) = 'high' THEN 1 ELSE 0 END) AS high_count")
            ->first();
        $critical = (int) ($recommendationCounts?->critical_count ?? 0);
        $high = (int) ($recommendationCounts?->high_count ?? 0);

        $urlIds = $idsFor('urls.view');
        $totalUrls = SubscriptionWebUrl::query()->whereIn('subscription_id', $urlIds)->count();
        $downUrls = SubscriptionWebUrl::query()->whereIn('subscription_id', $urlIds)
            ->where('is_active', true)->where('is_live', false)->count();

        $costIds = $idsFor('cost.view');
        $monthStart = now()->startOfMonth()->toDateString();
        $actualRows = AzureSubscriptionCost::query()
            ->whereIn('subscription_id', $costIds)
            ->where('granularity', 'monthly')
            ->whereDate('period_start', $monthStart)
            ->get(['subscription_id', 'amount', 'currency']);
        $budgetRows = AzureBudget::query()
            ->whereIn('subscription_id', $costIds)
            ->whereRaw('UPPER(time_grain) = ?', ['MONTHLY'])
            ->where('amount', '>', 0)
            ->where(fn (Builder $query) => $query->whereNull('start_date')->orWhereDate('start_date', '<=', today()))
            ->where(fn (Builder $query) => $query->whereNull('end_date')->orWhereDate('end_date', '>=', today()))
            ->get(['subscription_id', 'amount', 'currency']);

        $actualBySubscription = $actualRows->keyBy('subscription_id');
        $eligibleBudgetRows = $budgetRows->filter(function (AzureBudget $budget) use ($actualBySubscription): bool {
            $actual = $actualBySubscription->get($budget->subscription_id);
            return $actual !== null
                && filled($actual->currency)
                && filled($budget->currency)
                && strtoupper((string) $actual->currency) === strtoupper((string) $budget->currency);
        })->values();
        $eligibleActualIds = $eligibleBudgetRows->pluck('subscription_id')->unique()->values();
        $eligibleActualRows = $actualRows->whereIn('subscription_id', $eligibleActualIds);
        $actualCurrencies = $eligibleActualRows->pluck('currency')->filter()->map(fn ($value) => strtoupper((string) $value))->unique()->values();
        $budgetCurrencies = $eligibleBudgetRows->pluck('currency')->filter()->map(fn ($value) => strtoupper((string) $value))->unique()->values();
        $formatByCurrency = function ($rows, string $amountField): string {
            return $rows->filter(fn ($row) => filled($row->currency))
                ->groupBy(fn ($row) => strtoupper((string) $row->currency))
                ->map(fn ($currencyRows, $currency) => $currency . ' ' . number_format((float) $currencyRows->sum(fn ($row) => (float) $row->{$amountField}), 2))
                ->sortKeys()->implode(' · ');
        };
        $mtdCost = $formatByCurrency($actualRows, 'amount');
        $mtdCost = $mtdCost !== '' ? $mtdCost : '—';

        $utilization = '—';
        $utilizationDescription = 'Comparable monthly budget and actual data unavailable';
        if ($eligibleBudgetRows->isNotEmpty()) {
            $utilizationByCurrency = $eligibleBudgetRows
                ->groupBy(fn (AzureBudget $budget): string => strtoupper((string) $budget->currency))
                ->map(function ($currencyBudgets, string $currency) use ($eligibleActualRows): ?string {
                    $subscriptionIds = $currencyBudgets->pluck('subscription_id')->unique();
                    $actual = (float) $eligibleActualRows
                        ->whereIn('subscription_id', $subscriptionIds)
                        ->filter(fn ($row) => strtoupper((string) $row->currency) === $currency)
                        ->sum(fn ($row) => (float) $row->amount);
                    $budget = (float) $currencyBudgets->sum(fn (AzureBudget $row) => (float) $row->amount);
                    return $budget > 0 ? $currency . ' ' . number_format(($actual / $budget) * 100, 1) . '%' : null;
                })->filter()->values();
            if ($utilizationByCurrency->isNotEmpty()) {
                $utilization = $utilizationByCurrency->implode(' · ');
                $utilizationDescription = 'Weighted by currency across subscriptions with matching actuals and budgets';
            }
        } elseif ($budgetRows->isNotEmpty() && $actualRows->isNotEmpty()) {
            $utilizationDescription = 'No matching budget and actual currencies';
        }

        $budgetRiskCount = $costIds === [] ? null : $this->budgetRiskSubscriptionCount($costIds, $monthStart);

        return [
            Stat::make('Total Business Units', number_format($businessUnitIds->count()))
                ->description('Within accessible subscription scope')->icon('heroicon-o-building-office-2')->color('primary'),
            Stat::make('Total Projects', number_format($projectIds->count()))
                ->description('Within accessible subscription scope')->icon('heroicon-o-rectangle-stack')->color('primary'),
            Stat::make('Total Subscriptions', number_format(count($subscriptionIds)))
                ->description('Accessible subscriptions')->icon('heroicon-o-cloud')->color('primary'),
            Stat::make('Average Security Score', $averageScore === null ? '—' : number_format($averageScore, 2) . '%')
                ->description('Latest score per subscription with security access')
                ->icon('heroicon-o-shield-check')->color($averageScore !== null && $averageScore < 80 ? 'danger' : 'success'),
            Stat::make('Subscriptions Below 80%', $securityIds === [] ? '—' : number_format($below80))
                ->description($securityIds === [] ? 'No security access' : 'Based on each subscription’s latest score')->icon('heroicon-o-exclamation-triangle')
                ->color($securityIds === [] ? 'gray' : ($below80 > 0 ? 'danger' : 'success')),
            Stat::make('Critical & High Recommendations', $securityIds === [] ? '—' : number_format($critical + $high))
                ->description($securityIds === [] ? 'No security access' : 'Critical: ' . number_format($critical) . ' · High: ' . number_format($high))
                ->icon('heroicon-o-shield-exclamation')->color($securityIds === [] ? 'gray' : (($critical + $high) > 0 ? 'danger' : 'success')),
            Stat::make('Total URLs', $urlIds === [] ? '—' : number_format($totalUrls))
                ->description($urlIds === [] ? 'No URL access' : 'Registered URLs with URL access')->icon('heroicon-o-globe-alt')->color('primary'),
            Stat::make('URLs Down', $urlIds === [] ? '—' : number_format($downUrls))
                ->description($urlIds === [] ? 'No URL access' : 'Active URLs currently reporting down')->icon('heroicon-o-x-circle')->color($urlIds === [] ? 'gray' : ($downUrls > 0 ? 'danger' : 'success')),
            Stat::make('MTD Cost', $mtdCost)
                ->description('Current month actual cost · grouped by currency')->icon('heroicon-o-banknotes')->color('primary'),
            Stat::make('Budget Utilization', $utilization)
                ->description($utilizationDescription)->icon('heroicon-o-wallet')->color('primary'),
            Stat::make('Likely to Cross Budget', $budgetRiskCount === null ? '—' : number_format($budgetRiskCount))
                ->description($budgetRiskCount === null ? 'No cost access' : 'Projected month-end cost exceeds an active monthly budget')
                ->icon('heroicon-o-chart-bar-square')->color($budgetRiskCount === null ? 'gray' : ($budgetRiskCount > 0 ? 'danger' : 'success')),
        ];
    }

    private function budgetRiskSubscriptionCount(array $subscriptionIds, string $monthStart): int
    {
        if ($subscriptionIds === []) {
            return 0;
        }

        return AzureBudget::query()
            ->join('azure_subscription_costs as actual_costs', function ($join) use ($monthStart): void {
                $join->whereRaw('BINARY actual_costs.subscription_id = BINARY azure_budgets.subscription_id')
                    ->where('actual_costs.granularity', '=', 'monthly')
                    ->whereDate('actual_costs.period_start', '=', $monthStart);
            })
            ->join('azure_cost_forecasts as forecasts', function ($join) use ($monthStart): void {
                $join->whereRaw('BINARY forecasts.subscription_id = BINARY azure_budgets.subscription_id')
                    ->whereDate('forecasts.fetched_at', '>=', $monthStart);
            })
            ->whereIn('azure_budgets.subscription_id', $subscriptionIds)
            ->whereRaw('UPPER(azure_budgets.time_grain) = ?', ['MONTHLY'])
            ->where('azure_budgets.amount', '>', 0)
            ->where(fn (Builder $query) => $query->whereNull('azure_budgets.start_date')->orWhereDate('azure_budgets.start_date', '<=', today()))
            ->where(fn (Builder $query) => $query->whereNull('azure_budgets.end_date')->orWhereDate('azure_budgets.end_date', '>=', today()))
            ->whereNotNull('actual_costs.currency')
            ->whereNotNull('azure_budgets.currency')
            ->whereNotNull('forecasts.currency')
            ->whereRaw('BINARY UPPER(actual_costs.currency) = BINARY UPPER(azure_budgets.currency)')
            ->whereRaw('BINARY UPPER(forecasts.currency) = BINARY UPPER(azure_budgets.currency)')
            ->whereRaw('(actual_costs.amount + forecasts.forecast_amount) > azure_budgets.amount')
            ->distinct('azure_budgets.subscription_id')
            ->count('azure_budgets.subscription_id');
    }
}
