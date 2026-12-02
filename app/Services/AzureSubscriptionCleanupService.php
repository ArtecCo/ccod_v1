<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AzureSubscription;

class AzureSubscriptionCleanupService
{
    private const GRACE_HOURS = 24;

    /** @param array<int, string> $discoveredIds */
    public function reconcile(array $discoveredIds): array
    {
        $discovered = array_fill_keys($discoveredIds, true);
        $stats = ['pending_removal' => 0, 'restored' => 0, 'archived' => 0];

        $subscriptions = AzureSubscription::withoutGlobalScope('subscription_lifecycle')
            ->orderBy('subscription_id')
            ->get();

        foreach ($subscriptions as $subscription) {
            if (isset($discovered[$subscription->subscription_id])) {
                if ($subscription->access_status !== 'available') {
                    $subscription->forceFill([
                        'access_status' => 'available',
                        'pending_removal_at' => null,
                    ])->saveQuietly();
                    $stats['restored']++;
                    $this->recordRestoration($subscription);
                }
                continue;
            }

            if ($subscription->access_status === 'archived') {
                continue;
            }

            if ($subscription->access_status !== 'pending_removal' || $subscription->pending_removal_at === null) {
                $subscription->forceFill([
                    'access_status' => 'pending_removal',
                    'pending_removal_at' => now(),
                ])->saveQuietly();
                $stats['pending_removal']++;
                $this->audit(
                    'Azure Subscription Pending Removal',
                    'The subscription was absent from a complete Azure discovery and entered a 24-hour recovery window. No data was deleted.',
                    $subscription,
                    ['subscription_id' => $subscription->subscription_id, 'grace_hours' => self::GRACE_HOURS],
                );
                continue;
            }

            if ($subscription->pending_removal_at->gt(now()->subHours(self::GRACE_HOURS))) {
                $stats['pending_removal']++;
                continue;
            }

            // Archive instead of hard-deleting: all operational and historical
            // records, mappings, notifications, and cost history remain intact.
            $subscription->forceFill(['access_status' => 'archived'])->saveQuietly();
            $stats['archived']++;
            $this->audit(
                'Azure Subscription Archived',
                'The subscription remained inaccessible beyond the 24-hour recovery window. It was hidden from active application queries; no related data was deleted.',
                $subscription,
                ['subscription_id' => $subscription->subscription_id, 'data_deleted' => false],
            );
        }

        return $stats;
    }

    public function recordRestoration(AzureSubscription $subscription): void
    {
        $this->audit(
            'Azure Subscription Access Restored',
            'The subscription reappeared in Azure discovery and was restored to active application queries.',
            $subscription,
            ['subscription_id' => $subscription->subscription_id],
        );
    }

    private function audit(string $event, string $description, AzureSubscription $subscription, array $properties): void
    {
        app(AuditLogger::class)->log(
            event: $event,
            description: $description,
            subject: $subscription,
            properties: $properties,
            logName: 'Maintenance',
            tags: ['azure', 'subscription', 'lifecycle'],
        );
    }
}
