<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AzureAlert;
use App\Models\AzureSubscription;
use App\Models\User;
use Illuminate\Support\Collection;

class ConsolidatedAlertAggregationService
{
    private const SEVERITIES = ['Sev0', 'Sev1', 'Sev2', 'Sev3', 'Sev4'];

    /**
     * Aggregate the current active-alert snapshot for subscriptions the user
     * can access and is permitted to view alerts for.
     *
     * @return array{
     *     subscriptions: Collection<int, array<string, mixed>>,
     *     health_rows: Collection<int, array<string, mixed>>,
     *     rankings: array<string, Collection<int, array<string, mixed>>>
     * }
     */
    public function summarize(User $user, string $filter = 'all'): array
    {
        $authorization = app(AccessAuthorizationService::class);
        $subscriptionQuery = $authorization->accessibleSubscriptionQuery($user);

        if (preg_match('/^project:(\d+)$/', $filter, $matches) === 1) {
            $subscriptionQuery->whereHas(
                'projects',
                fn ($query) => $query->whereKey((int) $matches[1]),
            );
        } elseif (preg_match('/^business_unit:(\d+)$/', $filter, $matches) === 1) {
            $subscriptionQuery->whereHas(
                'projects',
                fn ($query) => $query->where('business_unit_id', (int) $matches[1]),
            );
        } elseif ($filter !== 'all') {
            abort(403);
        }

        $subscriptions = $subscriptionQuery->get()
            ->filter(fn (AzureSubscription $subscription): bool =>
                $authorization->hasPermission($user, 'alerts.view', $subscription)
            )
            ->values();

        $rows = $subscriptions->map(function (AzureSubscription $subscription): array {
            return [
                'subscription_id' => (string) $subscription->subscription_id,
                'display_name' => (string) $subscription->display_name,
                'counts' => array_fill_keys(self::SEVERITIES, 0),
                'total' => 0,
                'health' => 'no_alerts',
                'health_label' => 'No active alerts',
            ];
        })->keyBy('subscription_id');

        $subscriptionIds = $rows->keys()->all();

        if ($subscriptionIds !== []) {
            $aggregates = AzureAlert::query()
                ->whereIn('subscription_id', $subscriptionIds)
                ->selectRaw('subscription_id, severity, COUNT(*) AS aggregate')
                ->groupBy('subscription_id', 'severity')
                ->get();

            foreach ($aggregates as $aggregate) {
                $subscriptionId = (string) $aggregate->subscription_id;
                if (! $rows->has($subscriptionId)) {
                    continue;
                }

                $count = (int) $aggregate->aggregate;
                $row = $rows->get($subscriptionId);
                $row['total'] += $count;

                if (in_array($aggregate->severity, self::SEVERITIES, true)) {
                    $row['counts'][$aggregate->severity] = $count;
                }

                $rows->put($subscriptionId, $row);
            }
        }

        $rows = $rows->map(function (array $row): array {
            if ($row['counts']['Sev0'] > 0) {
                $row['health'] = 'critical';
                $row['health_label'] = 'Critical';
            } elseif ($row['counts']['Sev1'] > 0) {
                $row['health'] = 'warning';
                $row['health_label'] = 'Warning';
            } elseif ($row['total'] > 0) {
                $row['health'] = 'healthy';
                $row['health_label'] = 'Healthy';
            }

            return $row;
        })->values();

        $healthOrder = ['critical' => 0, 'warning' => 1, 'healthy' => 2, 'no_alerts' => 3];
        $healthRows = $rows->sort(function (array $a, array $b) use ($healthOrder): int {
            $healthComparison = $healthOrder[$a['health']] <=> $healthOrder[$b['health']];
            if ($healthComparison !== 0) {
                return $healthComparison;
            }

            $totalComparison = $b['counts']['Sev0'] + $b['counts']['Sev1']
                <=> $a['counts']['Sev0'] + $a['counts']['Sev1'];

            return $totalComparison !== 0
                ? $totalComparison
                : strcasecmp($a['display_name'], $b['display_name']);
        })->values();

        $rankings = [];
        foreach (self::SEVERITIES as $severity) {
            $rankings[$severity] = $rows
                ->filter(fn (array $row): bool => $row['counts'][$severity] > 0)
                ->sort(function (array $a, array $b) use ($severity): int {
                    $countComparison = $b['counts'][$severity] <=> $a['counts'][$severity];

                    return $countComparison !== 0
                        ? $countComparison
                        : strcasecmp($a['display_name'], $b['display_name']);
                })
                ->take(5)
                ->values();
        }

        $chartRows = $rows->sort(function (array $a, array $b): int {
            $totalComparison = $b['total'] <=> $a['total'];

            return $totalComparison !== 0
                ? $totalComparison
                : strcasecmp($a['display_name'], $b['display_name']);
        })->values();

        return [
            'subscriptions' => $chartRows,
            'health_rows' => $healthRows,
            'rankings' => $rankings,
        ];
    }
}
