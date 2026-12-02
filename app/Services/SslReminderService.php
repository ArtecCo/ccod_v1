<?php

namespace App\Services;

use App\Models\SslReminderRule;
use App\Models\SubscriptionWebUrl;
use Illuminate\Support\Facades\DB;

class SslReminderService
{
    /**
     * Dispatch one SSL-expiry event per certificate when at least one
     * notification rule matches. The selected reminder rule supplies severity
     * only; it does not decide whether or when the notification is triggered.
     */
    public function check(SubscriptionWebUrl $webUrl): int
    {
        if (! $webUrl->is_active || ! $webUrl->ssl_expires_at || $webUrl->ssl_days_remaining === null) {
            return 0;
        }

        $daysRemaining = (int) $webUrl->ssl_days_remaining;
        if ($daysRemaining < 0) {
            return 0;
        }

        // The nearest configured threshold determines the classification.
        // E.g. 15 days selects the 15-day Attention class, not both 30 and 15.
        $classification = SslReminderRule::query()
            ->where('enabled', true)
            ->where('threshold_days', '>=', $daysRemaining)
            ->orderBy('threshold_days')
            ->first();

        if (! $classification) {
            return 0;
        }

        $context = [
            'web_url_id' => (int) $webUrl->id,
            'url' => (string) $webUrl->url,
            'domain' => (string) (parse_url($webUrl->url, PHP_URL_HOST) ?: $webUrl->url),
            'subscription_id' => (string) $webUrl->subscription_id,
            'subscription_name' => $webUrl->subscription?->display_name,
            'certificate_expires_at' => $webUrl->ssl_expires_at->toIso8601String(),
            'days_until_expiry' => $daysRemaining,
            'severity' => strtoupper((string) $classification->severity),
            'occurred_at' => now()->toIso8601String(),
        ];

        $notificationRules = app(NotificationRuleService::class);

        // Notification-rule conditions alone decide whether this event is sent.
        // Empty conditions count as a match, just as they do in trigger().
        if (! $notificationRules->configuredRuleMatches('web_url.ssl.expiring', $context)) {
            return 0;
        }

        // Use one stable ledger key for all severity classes. This prevents a
        // later classification change (e.g. Attention to Warning) from
        // generating another notification for the same certificate.
        $ledgerRule = SslReminderRule::query()
            ->where('enabled', true)
            ->orderBy('id')
            ->first();

        if (! $ledgerRule) {
            return 0;
        }

        $delivery = [
            'ssl_reminder_rule_id' => $ledgerRule->id,
            'subscription_web_url_id' => $webUrl->id,
            'certificate_expires_at' => $webUrl->ssl_expires_at->toDateTimeString(),
        ];

        $inserted = DB::table('ssl_reminder_deliveries')->insertOrIgnore([
            ...$delivery,
            'dispatched_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($inserted !== 1) {
            return 0;
        }

        // The notification rule owns destinations and delivery decisions.
        // If nothing could be dispatched, release the ledger entry for retry.
        $dispatched = $notificationRules->trigger('web_url.ssl.expiring', $context);

        if ($dispatched === 0) {
            DB::table('ssl_reminder_deliveries')
                ->where($delivery)
                ->delete();
        }

        return $dispatched;
    }
}
