<?php

declare(strict_types=1);

namespace App\Filament\Pages\Widgets;

use App\Filament\Resources\AzureSubscriptions\AzureSubscriptionResource;
use App\Models\AzureBudget;
use App\Models\AzureSubscription;
use App\Models\User;
use App\Services\AccessAuthorizationService;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class ConsolidatedOverviewBudgetRiskTable extends TableWidget
{
    protected static bool $isLazy = true;

    protected static ?string $pollingInterval = '10s';

    protected int | string | array $columnSpan = 'full';

    protected function getTableHeading(): ?string
    {
        return 'Subscriptions Likely to Cross Budget';
    }

    protected function getTableQuery(): Builder
    {
        $user = auth()->guard('web')->user();
        abort_unless($user instanceof User, 403);

        $authorization = app(AccessAuthorizationService::class);
        $ids = $authorization->accessibleSubscriptionQuery($user)->get()
            ->filter(fn (AzureSubscription $subscription): bool => $authorization->hasPermission($user, 'cost.view', $subscription))
            ->pluck('subscription_id')->all();
        $monthStart = now()->startOfMonth()->toDateString();

        return AzureBudget::query()
            ->select('azure_budgets.*')
            ->selectRaw('(actual_costs.amount + forecasts.forecast_amount) AS projected_month_end_cost')
            ->join('azure_subscription_costs as actual_costs', function ($join) use ($monthStart): void {
                $join->whereRaw('BINARY actual_costs.subscription_id = BINARY azure_budgets.subscription_id')
                    ->where('actual_costs.granularity', '=', 'monthly')
                    ->whereDate('actual_costs.period_start', '=', $monthStart);
            })
            ->join('azure_cost_forecasts as forecasts', function ($join) use ($monthStart): void {
                $join->whereRaw('BINARY forecasts.subscription_id = BINARY azure_budgets.subscription_id')
                    ->whereDate('forecasts.fetched_at', '>=', $monthStart);
            })
            ->whereIn('azure_budgets.subscription_id', $ids)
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
            ->with('subscription:subscription_id,display_name')
            ->orderByDesc('projected_month_end_cost');
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('subscription.display_name')->label('Subscription')->searchable()->weight('medium'),
                TextColumn::make('budget_name')->label('Budget')->placeholder('Unnamed budget'),
                TextColumn::make('amount')->label('Monthly Budget')
                    ->formatStateUsing(fn ($state, AzureBudget $record): string => strtoupper((string) $record->currency) . ' ' . number_format((float) $state, 2)),
                TextColumn::make('projected_month_end_cost')->label('Projected Month-end')
                    ->formatStateUsing(fn ($state, AzureBudget $record): string => strtoupper((string) $record->currency) . ' ' . number_format((float) $state, 2)),
                TextColumn::make('forecast_overage')->label('Projected Overage')
                    ->state(fn (AzureBudget $record): float => (float) $record->projected_month_end_cost - (float) $record->amount)
                    ->formatStateUsing(fn ($state, AzureBudget $record): string => strtoupper((string) $record->currency) . ' ' . number_format((float) $state, 2))
                    ->color('danger'),
            ])
            ->recordUrl(fn (AzureBudget $record): string => AzureSubscriptionResource::getUrl('view', ['record' => $record->subscription_id]))
            ->paginated([10, 25, 50])->defaultPaginationPageOption(10)->striped(false);
    }
}
