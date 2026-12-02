<?php

namespace App\Services;

use App\Models\AzureSubscription;
use App\Models\SubscriptionWebUrl;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Throwable;

class SubscriptionWebUrlMonitor
{
    public function check(SubscriptionWebUrl $webUrl): SubscriptionWebUrl
    {
        if (! $this->isMonitorable($webUrl)) {
            return $webUrl;
        }

        $previous = [
            'is_live' => $webUrl->is_live,
            'ssl_expires_at' => $webUrl->ssl_expires_at?->copy(),
            'ssl_days_remaining' => $webUrl->ssl_days_remaining,
        ];

        $startedAt = microtime(true);
        $parts = parse_url($webUrl->url);
        $isHttps = strtolower($parts['scheme'] ?? '') === 'https' && ! empty($parts['host']);

        if ($isHttps) {
            $this->checkHttps($webUrl, $parts, $startedAt);
        } else {
            $this->checkHttp($webUrl, $startedAt);
        }

        $webUrl->last_checked_at = now();
        $webUrl->save();

        $this->dispatchMonitoringEvents($webUrl->refresh(), $previous);

        return $webUrl->refresh();
    }

    /**
     * Only monitor URLs that are unassigned or belong to an available Azure
     * subscription. This is a final guard for callers outside scheduled queries.
     *
     * @param iterable<SubscriptionWebUrl> $webUrls
     * @return array<int, SubscriptionWebUrl>
     */
    private function monitorableUrls(iterable $webUrls): array
    {
        $items = is_array($webUrls) ? array_values($webUrls) : collect($webUrls)->values()->all();
        $subscriptionIds = collect($items)
            ->pluck('subscription_id')
            ->filter()
            ->unique()
            ->values();

        if ($subscriptionIds->isEmpty()) {
            return $items;
        }

        $availableIds = AzureSubscription::query()
            ->whereIn('subscription_id', $subscriptionIds)
            ->pluck('subscription_id')
            ->all();
        $available = array_fill_keys($availableIds, true);

        return array_values(array_filter(
            $items,
            static fn (SubscriptionWebUrl $item): bool => $item->subscription_id === null
                || isset($available[$item->subscription_id]),
        ));
    }

    private function isMonitorable(SubscriptionWebUrl $webUrl): bool
    {
        if ($webUrl->subscription_id === null) {
            return true;
        }

        return AzureSubscription::query()
            ->whereKey($webUrl->subscription_id)
            ->exists();
    }

    private function monitoringSnapshot(SubscriptionWebUrl $webUrl): array
    {
        return [
            'is_live' => $webUrl->is_live,
            'ssl_expires_at' => $webUrl->ssl_expires_at?->copy(),
            'ssl_days_remaining' => $webUrl->ssl_days_remaining,
        ];
    }

    private function dispatchMonitoringEvents(SubscriptionWebUrl $webUrl, array $previous): void
    {
        $subscriptionName = $webUrl->subscription?->display_name;
        $domain = parse_url($webUrl->url, PHP_URL_HOST) ?: $webUrl->url;
        $base = [
            'web_url_id' => (int) $webUrl->getKey(),
            'url' => (string) $webUrl->url,
            'domain' => (string) $domain,
            'subscription_id' => (string) $webUrl->subscription_id,
            'subscription_name' => $subscriptionName,
            'http_status' => $webUrl->http_status,
            'last_check_error' => $webUrl->last_check_error,
            'response_time_ms' => $webUrl->response_time_ms,
            'checked_at' => $webUrl->last_checked_at?->toIso8601String(),
            'occurred_at' => now()->toIso8601String(),
        ];

        $rules = app(NotificationRuleService::class);

        try {
            if ($previous['is_live'] === true && ! $webUrl->is_live) {
                $rules->trigger('web_url.down', $base);
            } elseif ($previous['is_live'] === false && $webUrl->is_live) {
                $rules->trigger('web_url.recovered', $base);
            }

            $previousExpiry = $previous['ssl_expires_at'];
            $currentExpiry = $webUrl->ssl_expires_at;

            if ($currentExpiry !== null && $previousExpiry !== null && $currentExpiry->greaterThan($previousExpiry)) {
                $rules->trigger('web_url.ssl.renewed', [
                    ...$base,
                    'previous_expires_at' => $previousExpiry->toIso8601String(),
                    'certificate_expires_at' => $currentExpiry->toIso8601String(),
                ]);
            }

            if ($currentExpiry !== null && $currentExpiry->isPast()
                && ($previousExpiry === null || ! $previousExpiry->isPast())) {
                $rules->trigger('web_url.ssl.expired', [
                    ...$base,
                    'certificate_expires_at' => $currentExpiry->toIso8601String(),
                    'days_since_expiry' => (int) abs(now()->diffInDays($currentExpiry, false)),
                ]);
            }

            // SSL expiry notifications have one dispatch path. Classification is
            // resolved by SslReminderService and only supplies the event severity.
            app(\App\Services\SslReminderService::class)->check($webUrl);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    /**
     * Check a bounded batch concurrently. Response bodies are discarded because
     * the monitor only needs status, timing and TLS certificate metadata.
     *
     * @param iterable<SubscriptionWebUrl> $webUrls
     */
    public function checkMany(iterable $webUrls, int $concurrency = 10): void
    {
        $items = $this->monitorableUrls($webUrls);
        $concurrency = max(1, min(25, $concurrency));

        if (! function_exists('curl_multi_init') || ! function_exists('curl_init')) {
            foreach ($items as $item) {
                $this->check($item);
            }
            return;
        }

        foreach (array_chunk($items, $concurrency) as $batch) {
            $multi = curl_multi_init();
            $handles = [];

            foreach ($batch as $webUrl) {
                $previous = $this->monitoringSnapshot($webUrl);
                $startedAt = microtime(true);
                $parts = parse_url($webUrl->url) ?: [];
                $isHttps = strtolower($parts['scheme'] ?? '') === 'https';
                $handle = curl_init($webUrl->url);

                if ($handle === false) {
                    $webUrl->is_live = false;
                    $webUrl->http_status = null;
                    $webUrl->response_time_ms = 0;
                    $webUrl->last_check_error = 'Unable to initialize cURL.';
                    $this->clearSslData($webUrl, $isHttps ? false : null);
                    $webUrl->last_checked_at = now();
                    $webUrl->save();
                    $this->dispatchMonitoringEvents($webUrl->refresh(), $previous);
                    continue;
                }

                $options = [
                    CURLOPT_RETURNTRANSFER => false,
                    CURLOPT_WRITEFUNCTION => static fn ($curl, string $data): int => strlen($data),
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_MAXREDIRS => 5,
                    CURLOPT_CONNECTTIMEOUT => 5,
                    CURLOPT_TIMEOUT => 10,
                    CURLOPT_USERAGENT => 'CCOD Web URL Monitor/1.0',
                    CURLOPT_SSL_VERIFYPEER => true,
                    CURLOPT_SSL_VERIFYHOST => 2,
                ];

                if ($isHttps && defined('CURLOPT_CERTINFO') && defined('CURLINFO_CERTINFO')) {
                    $options[CURLOPT_CERTINFO] = true;
                }

                curl_setopt_array($handle, $options);
                curl_multi_add_handle($multi, $handle);
                $handles[spl_object_id($handle)] = [
                    'handle' => $handle,
                    'model' => $webUrl,
                    'started' => $startedAt,
                    'previous' => $previous,
                    'host' => $parts['host'] ?? '',
                    'https' => $isHttps,
                ];
            }

            do {
                do {
                    $status = curl_multi_exec($multi, $running);
                } while ($status === CURLM_CALL_MULTI_PERFORM);

                if ($running > 0) {
                    $selected = curl_multi_select($multi, 1.0);
                    if ($selected === -1) {
                        usleep(100000);
                    }
                }
            } while ($running > 0 && $status === CURLM_OK);

            foreach ($handles as $entry) {
                $handle = $entry['handle'];
                /** @var SubscriptionWebUrl $webUrl */
                $webUrl = $entry['model'];
                $error = curl_error($handle);
                $info = curl_getinfo($handle);
                $httpStatus = (int) ($info['http_code'] ?? 0);

                $webUrl->is_live = $this->isHealthyStatus($httpStatus);
                $webUrl->http_status = $httpStatus > 0 ? $httpStatus : null;
                $webUrl->response_time_ms = (int) round((microtime(true) - $entry['started']) * 1000);
                $webUrl->last_check_error = $error !== '' ? $error : null;

                if ($entry['https']) {
                    $certificates = defined('CURLINFO_CERTINFO') ? curl_getinfo($handle, CURLINFO_CERTINFO) : null;
                    $certificatePem = $this->extractLeafCertificate($certificates);
                    if ($certificatePem !== null) {
                        $this->applyCertificateData($webUrl, $certificatePem, $entry['host']);
                    } else {
                        $this->clearSslData($webUrl, $httpStatus === 0 ? false : null);
                    }
                } else {
                    $this->clearSslData($webUrl);
                }

                $webUrl->last_checked_at = now();
                $webUrl->save();
                $this->dispatchMonitoringEvents($webUrl->refresh(), $entry['previous']);

                curl_multi_remove_handle($multi, $handle);
                curl_close($handle);
            }

            curl_multi_close($multi);
        }
    }


    /**
     * Check URL availability without inspecting or changing SSL certificate data.
     *
     * @param iterable<SubscriptionWebUrl> $webUrls
     */
    public function checkAvailabilityMany(iterable $webUrls, int $concurrency = 10): void
    {
        $items = $this->monitorableUrls($webUrls);
        $concurrency = max(1, min(25, $concurrency));

        if (! function_exists('curl_multi_init') || ! function_exists('curl_init')) {
            foreach ($items as $item) {
                $this->checkAvailability($item);
            }
            return;
        }

        foreach (array_chunk($items, $concurrency) as $batch) {
            $multi = curl_multi_init();
            $handles = [];

            foreach ($batch as $webUrl) {
                $previousIsLive = $webUrl->is_live;
                $startedAt = microtime(true);
                $handle = curl_init($webUrl->url);

                if ($handle === false) {
                    [$status, $error, $responseTime] = $this->retryAvailabilityRequest($webUrl->url, 0);
                    if ($status > 0) {
                        $webUrl->is_live = $this->isHealthyStatus($status);
                    }
                    $webUrl->http_status = $status > 0 ? $status : null;
                    $webUrl->response_time_ms = $responseTime;
                    $webUrl->last_check_error = $error !== '' ? $error : 'Unable to initialize cURL.';
                    $webUrl->last_checked_at = now();
                    $webUrl->save();
                    $this->dispatchAvailabilityEvents($webUrl->refresh(), $previousIsLive);
                    continue;
                }

                curl_setopt_array($handle, [
                    CURLOPT_RETURNTRANSFER => false,
                    CURLOPT_WRITEFUNCTION => static fn ($curl, string $data): int => strlen($data),
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_MAXREDIRS => 5,
                    CURLOPT_CONNECTTIMEOUT => 8,
                    CURLOPT_TIMEOUT => 20,
                    CURLOPT_USERAGENT => 'CCOD Web URL Monitor/1.0',
                    CURLOPT_SSL_VERIFYPEER => true,
                    CURLOPT_SSL_VERIFYHOST => 2,
                ]);
                curl_multi_add_handle($multi, $handle);
                $handles[spl_object_id($handle)] = [
                    'handle' => $handle,
                    'model' => $webUrl,
                    'started' => $startedAt,
                    'previous' => $previousIsLive,
                ];
            }

            do {
                do {
                    $status = curl_multi_exec($multi, $running);
                } while ($status === CURLM_CALL_MULTI_PERFORM);

                if ($running > 0 && curl_multi_select($multi, 1.0) === -1) {
                    usleep(100000);
                }
            } while ($running > 0 && $status === CURLM_OK);

            foreach ($handles as $entry) {
                $handle = $entry['handle'];
                /** @var SubscriptionWebUrl $webUrl */
                $webUrl = $entry['model'];
                $error = curl_error($handle);
                $httpStatus = (int) (curl_getinfo($handle)['http_code'] ?? 0);
                $responseTime = (int) round((microtime(true) - $entry['started']) * 1000);

                // A cURL multi error can leave a handle unfinished. Never treat
                // an empty status as a confirmed outage: retry it (and transient
                // throttling/server errors) through the regular HTTP client.
                if ($httpStatus === 0 || $httpStatus === 429 || $httpStatus >= 500) {
                    [$httpStatus, $error, $responseTime] = $this->retryAvailabilityRequest(
                        $webUrl->url,
                        $responseTime,
                    );
                }

                // No HTTP response after retries is inconclusive, not proof
                // that the website is down. Keep the last known availability.
                if ($httpStatus > 0) {
                    $webUrl->is_live = $this->isHealthyStatus($httpStatus);
                }
                $webUrl->http_status = $httpStatus > 0 ? $httpStatus : null;
                $webUrl->response_time_ms = $responseTime;
                $webUrl->last_check_error = $error !== '' ? $error : null;
                $webUrl->last_checked_at = now();
                $webUrl->save();
                $this->dispatchAvailabilityEvents($webUrl->refresh(), $entry['previous']);

                curl_multi_remove_handle($multi, $handle);
                curl_close($handle);
            }

            curl_multi_close($multi);
        }
    }

    /**
     * Retry ambiguous network failures, throttling and server-side errors.
     * A response with an HTTP status is retained as the final result; only a
     * request that still cannot obtain a response is recorded with status 0.
     *
     * @return array{0:int,1:string,2:int}
     */
    private function retryAvailabilityRequest(string $url, int $initialResponseTime): array
    {
        $startedAt = microtime(true);
        $lastError = '';
        $lastHttpStatus = 0;

        for ($attempt = 1; $attempt <= 3; $attempt++) {
            try {
                $response = Http::timeout(10)
                    ->connectTimeout(5)
                    ->withOptions(['allow_redirects' => ['max' => 5, 'strict' => true, 'referer' => true]])
                    ->withHeaders(['User-Agent' => 'CCOD Web URL Monitor/1.0'])
                    ->get($url);

                $status = $response->status();
                $lastHttpStatus = $status;

                if ($status !== 429 && $status < 500) {
                    return [$status, '', (int) round((microtime(true) - $startedAt) * 1000)];
                }

                $lastError = "HTTP {$status}";
            } catch (Throwable $exception) {
                $lastError = $exception->getMessage();
            }

            if ($attempt < 3) {
                usleep($attempt * 300000);
            }
        }

        return [
            $lastHttpStatus,
            $lastError !== '' ? $lastError : 'Availability check failed after retries.',
            $initialResponseTime + (int) round((microtime(true) - $startedAt) * 1000),
        ];
    }

    private function checkAvailability(SubscriptionWebUrl $webUrl): void
    {
        $previousIsLive = $webUrl->is_live;
        $startedAt = microtime(true);

        try {
            $response = Http::timeout(10)
                ->connectTimeout(5)
                ->withOptions(['allow_redirects' => ['max' => 5, 'strict' => true, 'referer' => true]])
                ->withHeaders(['User-Agent' => 'CCOD Web URL Monitor/1.0'])
                ->get($webUrl->url);

            $status = $response->status();
            if ($status === 429 || $status >= 500) {
                [$status, $error, $responseTime] = $this->retryAvailabilityRequest(
                    $webUrl->url,
                    (int) round((microtime(true) - $startedAt) * 1000),
                );
                if ($status > 0) {
                    $webUrl->is_live = $this->isHealthyStatus($status);
                }
                $webUrl->http_status = $status > 0 ? $status : null;
                $webUrl->last_check_error = $error;
                $webUrl->response_time_ms = $responseTime;
                $webUrl->last_checked_at = now();
                $webUrl->save();
                $this->dispatchAvailabilityEvents($webUrl->refresh(), $previousIsLive);
                return;
            }

            $webUrl->is_live = $this->isHealthyStatus($status);
            $webUrl->http_status = $status;
            $webUrl->last_check_error = null;
        } catch (Throwable $exception) {
            [$status, $error, $responseTime] = $this->retryAvailabilityRequest(
                $webUrl->url,
                (int) round((microtime(true) - $startedAt) * 1000),
            );
            if ($status > 0) {
                $webUrl->is_live = $this->isHealthyStatus($status);
            }
            $webUrl->http_status = $status > 0 ? $status : null;
            $webUrl->last_check_error = $error !== '' ? $error : $exception->getMessage();
            $webUrl->response_time_ms = $responseTime;
            $webUrl->last_checked_at = now();
            $webUrl->save();
            $this->dispatchAvailabilityEvents($webUrl->refresh(), $previousIsLive);
            return;
        }

        $webUrl->response_time_ms = (int) round((microtime(true) - $startedAt) * 1000);
        $webUrl->last_checked_at = now();
        $webUrl->save();
        $this->dispatchAvailabilityEvents($webUrl->refresh(), $previousIsLive);
    }

    private function dispatchAvailabilityEvents(SubscriptionWebUrl $webUrl, ?bool $previousIsLive): void
    {
        if ($previousIsLive === null || $previousIsLive === $webUrl->is_live) {
            return;
        }

        $domain = parse_url($webUrl->url, PHP_URL_HOST) ?: $webUrl->url;
        $rules = app(NotificationRuleService::class);
        $payload = [
            'web_url_id' => (int) $webUrl->getKey(),
            'url' => (string) $webUrl->url,
            'domain' => (string) $domain,
            'subscription_id' => (string) $webUrl->subscription_id,
            'subscription_name' => $webUrl->subscription?->display_name,
            'http_status' => $webUrl->http_status,
            'last_check_error' => $webUrl->last_check_error,
            'response_time_ms' => $webUrl->response_time_ms,
            'checked_at' => $webUrl->last_checked_at?->toIso8601String(),
            'occurred_at' => now()->toIso8601String(),
        ];

        try {
            $rules->trigger($webUrl->is_live ? 'web_url.recovered' : 'web_url.down', $payload);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function checkHttps(SubscriptionWebUrl $webUrl, array $parts, float $startedAt): void
    {
        $host = $parts['host'];

        try {
            if (! function_exists('curl_init')) {
                throw new \RuntimeException('PHP cURL extension is not available.');
            }

            $curl = curl_init($webUrl->url);
            if ($curl === false) {
                throw new \RuntimeException('Unable to initialize cURL.');
            }

            $options = [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS => 5,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT => 10,
                CURLOPT_USERAGENT => 'CCOD Web URL Monitor/1.0',
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
            ];

            if (defined('CURLOPT_CERTINFO') && defined('CURLINFO_CERTINFO')) {
                $options[CURLOPT_CERTINFO] = true;
            }

            curl_setopt_array($curl, $options);

            curl_exec($curl);
            $error = curl_error($curl);
            $info = curl_getinfo($curl);
            $certificates = defined('CURLINFO_CERTINFO') ? curl_getinfo($curl, CURLINFO_CERTINFO) : null;
            curl_close($curl);

            $webUrl->response_time_ms = (int) round((microtime(true) - $startedAt) * 1000);
            $status = (int) ($info['http_code'] ?? 0);
            $webUrl->http_status = $status > 0 ? $status : null;
            $webUrl->is_live = $this->isHealthyStatus($status);
            $webUrl->last_check_error = $error !== '' ? $error : null;

            $certificatePem = $this->extractLeafCertificate($certificates);
            if ($certificatePem !== null) {
                $this->applyCertificateData($webUrl, $certificatePem, $host);
            } else {
                $this->clearSslData($webUrl, $status === 0 ? false : null);
            }
        } catch (Throwable $exception) {
            $webUrl->is_live = false;
            $webUrl->http_status = null;
            $webUrl->response_time_ms = (int) round((microtime(true) - $startedAt) * 1000);
            $webUrl->last_check_error = $exception->getMessage();
            $this->clearSslData($webUrl, false);
        }
    }

    private function checkHttp(SubscriptionWebUrl $webUrl, float $startedAt): void
    {
        try {
            $response = Http::timeout(10)
                ->connectTimeout(5)
                ->withOptions(array_filter([
                    'allow_redirects' => ['max' => 5, 'strict' => true, 'referer' => true],
                ], static fn ($value): bool => $value !== null))
                ->withHeaders(['User-Agent' => 'CCOD Web URL Monitor/1.0'])
                ->get($webUrl->url);

            $status = $response->status();
            $webUrl->is_live = $this->isHealthyStatus($status);
            $webUrl->http_status = $status;
            $webUrl->response_time_ms = (int) round((microtime(true) - $startedAt) * 1000);
            $webUrl->last_check_error = null;
            $this->clearSslData($webUrl);
        } catch (Throwable $exception) {
            $webUrl->is_live = false;
            $webUrl->http_status = null;
            $webUrl->response_time_ms = (int) round((microtime(true) - $startedAt) * 1000);
            $webUrl->last_check_error = $exception->getMessage();
            $this->clearSslData($webUrl);
        }
    }

    /**
     * Treat successful 2xx responses and expected authentication challenges as healthy.
     * The supplied status must be the final response after following redirects.
     */
    private function isHealthyStatus(int $status): bool
    {
        return ($status >= 200 && $status < 300)
            || in_array($status, [401, 403, 407, 511], true);
    }

    private function extractLeafCertificate(mixed $certificates): ?string
    {
        if (! is_array($certificates) || ! isset($certificates[0]) || ! is_array($certificates[0])) {
            return null;
        }

        $certificate = $certificates[0]['Cert'] ?? null;

        return is_string($certificate) && trim($certificate) !== '' ? $certificate : null;
    }

    private function applyCertificateData(SubscriptionWebUrl $webUrl, string $certificatePem, string $host): void
    {
        if (! function_exists('openssl_x509_parse')) {
            $this->clearSslData($webUrl);
            return;
        }

        $parsed = openssl_x509_parse($certificatePem);
        if ($parsed === false) {
            $this->clearSslData($webUrl);
            return;
        }

        $validFrom = isset($parsed['validFrom_time_t'])
            ? Carbon::createFromTimestamp((int) $parsed['validFrom_time_t'])
            : null;
        $expiresAt = isset($parsed['validTo_time_t'])
            ? Carbon::createFromTimestamp((int) $parsed['validTo_time_t'])
            : null;
        $hostnameMatches = function_exists('openssl_x509_check_host')
            ? openssl_x509_check_host($certificatePem, $host)
            : true;

        $webUrl->ssl_status = $validFrom !== null
            && $expiresAt !== null
            && now()->betweenIncluded($validFrom, $expiresAt)
            && $hostnameMatches;
        $webUrl->ssl_provider = $parsed['issuer']['O'] ?? $parsed['issuer']['CN'] ?? null;
        $webUrl->ssl_subject = $parsed['subject']['CN'] ?? null;
        $webUrl->ssl_issuer = $parsed['issuer']['CN'] ?? null;
        $webUrl->ssl_valid_from = $validFrom;
        $webUrl->ssl_expires_at = $expiresAt;
        $webUrl->ssl_days_remaining = $expiresAt === null
            ? null
            : (int) now()->diffInDays($expiresAt, false);
    }

    private function clearSslData(SubscriptionWebUrl $webUrl, ?bool $status = null): void
    {
        $webUrl->ssl_status = $status;
        $webUrl->ssl_provider = null;
        $webUrl->ssl_subject = null;
        $webUrl->ssl_issuer = null;
        $webUrl->ssl_valid_from = null;
        $webUrl->ssl_expires_at = null;
        $webUrl->ssl_days_remaining = null;
    }
}
