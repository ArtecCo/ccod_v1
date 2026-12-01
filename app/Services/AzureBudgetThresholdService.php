<?php

namespace App\Services;

use App\Models\AzureBudget;
use App\Models\AzureSubscription;
use App\Models\AzureSubscriptionCost;
use Illuminate\Support\Facades\DB;

class AzureBudgetThresholdService
{
    private const EVENT = 'azure.budget.threshold_reached';

    public function evaluate(AzureSubscription $subscription): int
    {
        $periodStart = now()->startOfMonth()->toDateString();
        $cost = AzureSubscriptionCost::query()
            ->where('subscription_id', $subscription->subscription_id)
            ->where('granularity', 'monthly')
            ->whereDate('period_start', $periodStart)
            ->first();

        // A missing row or a non-zero amount without currency is unknown data.
        // A confirmed zero amount is currency-neutral and can be compared using
        // each budget's own currency.
        if ($cost === null) {
            return 0;
        }

        $actualCost = (float) $cost->amount;
        $costCurrency = strtoupper(trim((string) $cost->currency));
        if ($costCurrency === '' && $actualCost !== 0.0) {
            return 0;
        }
        $rules = app(NotificationRuleService::class);
        $triggered = 0;

        $budgets = AzureBudget::query()
            ->where('subscription_id', $subscription->subscription_id)
            ->whereRaw('UPPER(time_grain) = ?', ['MONTHLY'])
            ->where('amount', '>', 0)
            ->where(function ($query): void {
                $query->whereNull('start_date')->orWhereDate('start_date', '<=', today());
            })
            ->where(function ($query): void {
                $query->whereNull('end_date')->orWhereDate('end_date', '>=', today());
            })
            ->get();

        foreach ($budgets as $budget) {
            $budgetCurrency = strtoupper(trim((string) $budget->currency));
            if ($budgetCurrency === '' || ($costCurrency !== '' && $budgetCurrency !== $costCurrency)) {
                continue;
            }

            $currency = $budgetCurrency;
            $budgetAmount = (float) $budget->amount;
            $context = [
                'budget_id' => (int) $budget->getKey(),
                'budget_name' => (string) $budget->budget_name,
                'subscription_id' => (string) $subscription->subscription_id,
                'subscription_name' => (string) $subscription->display_name,
                'actual_cost' => $actualCost,
                'budget_amount' => $budgetAmount,
                'threshold_percent' => round(($actualCost / $budgetAmount) * 100, 2),
                'currency' => $currency,
                'occurred_at' => now()->toIso8601String(),
            ];

            $currentMatched = $rules->configuredRuleMatches(self::EVENT, $context);
            $previousMatched = false;

            DB::transaction(function () use (
                $subscription,
                $budget,
                $periodStart,
                $actualCost,
                $budgetAmount,
                $currency,
                $currentMatched,
                &$previousMatched,
            ): void {
                DB::table('azure_budget_threshold_states')->insertOrIgnore([
                    'subscription_id' => $subscription->subscription_id,
                    'budget_name' => $budget->budget_name,
                    'period_start' => $periodStart,
                    'actual_cost' => 0,
                    'budget_amount' => $budgetAmount,
                    'threshold_percent' => 0,
                    'currency' => $currency,
                    'condition_matched' => false,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $state = DB::table('azure_budget_threshold_states')
                    ->where('subscription_id', $subscription->subscription_id)
                    ->where('budget_name', $budget->budget_name)
                    ->whereDate('period_start', $periodStart)
                    ->lockForUpdate()
                    ->first();

                $previousMatched = (bool) ($state->condition_matched ?? false);

                DB::table('azure_budget_threshold_states')
                    ->where('id', $state->id)
                    ->update([
                        'actual_cost' => $actualCost,
                        'budget_amount' => $budgetAmount,
                        'threshold_percent' => round(($actualCost / $budgetAmount) * 100, 2),
                        'currency' => $currency,
                        'condition_matched' => $currentMatched,
                        'updated_at' => now(),
                    ]);
            });

            if ($currentMatched && ! $previousMatched) {
                $triggered += $rules->trigger(self::EVENT, $context);
            }
        }

        return $triggered;
    }
}
