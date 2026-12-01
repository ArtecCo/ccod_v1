<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AzureSecurityAssessment;
use App\Models\AzureSubscription;
use App\Services\NotificationRuleService;
use Illuminate\Support\Carbon;
use Illuminate\Http\Client\Response;
use RuntimeException;

class AzureSecuritySyncService
{
    private const API_VERSION = '2024-04-01';
    private const PAGE_SIZE = 1000;

    public function __construct(
        private readonly AzureSubscriptionSyncService $azure,
        private readonly SubscriptionModuleSyncTracker $syncTracker,
    ) {
    }

    public function sync(?string $subscriptionId = null): array
    {
        // One UTC timestamp for the entire security sync run. The UI converts it to IST.
        $syncTimestamp = Carbon::now();

        $subscriptions = AzureSubscription::query()
            ->when($subscriptionId !== null, fn ($query) => $query->where('subscription_id', $subscriptionId))
            ->pluck('subscription_id')
            ->filter(fn (mixed $id): bool => is_string($id) && $id !== '')
            ->values()
            ->all();

        $stats = [
            'subscriptions' => count($subscriptions),
            'discovered' => 0,
            'created' => 0,
            'updated' => 0,
            'unchanged' => 0,
            'deleted' => 0,
        ];

        foreach ($subscriptions as $id) {
            $this->syncTracker->begin('security', [$id]);

            try {
                $result = $this->syncSubscription($id, $syncTimestamp);
                $this->syncTracker->succeed('security', [$id]);
            } catch (\Throwable $exception) {
                $this->syncTracker->fail('security', [$id], $exception->getMessage());
                throw $exception;
            }

            foreach ($result as $key => $value) {
                $stats[$key] += $value;
            }
        }

        return $stats;
    }

    private function syncSubscription(string $subscriptionId, Carbon $syncTimestamp): array
    {
        $stats = ['discovered' => 0, 'created' => 0, 'updated' => 0, 'unchanged' => 0, 'deleted' => 0];
        $seen = [];
        $skipToken = null;

        do {
            $payload = [
                'subscriptions' => [$subscriptionId],
                'query' => <<<'KQL'
securityresources
| where type =~ "microsoft.security/assessments"
| where tostring(properties.status.code) =~ "Unhealthy"
| extend resourceDetails = properties.resourceDetails
| extend additionalData = properties.additionalData
| extend resourceId = coalesce(
    tostring(properties.resourceDetails.id),
    tostring(properties.resourceDetails.Id),
    tostring(properties.resourceDetails.resourceId),
    tostring(properties.resourceDetails.ResourceId),
    tostring(properties.resourceDetails.resourceID),
    tostring(properties.additionalData.AzureResourceId),
    tostring(properties.additionalData.azureResourceId),
    tostring(properties.additionalData.resourceId),
    tostring(properties.additionalData.ResourceId),
    tostring(properties.additionalData.resourceID)
)
| extend resourceType = coalesce(
    tostring(properties.resourceDetails.ResourceType),
    tostring(properties.resourceDetails.resourceType),
    tostring(properties.additionalData.ResourceType),
    tostring(properties.additionalData.resourceType)
)
| extend recommendationName = coalesce(tostring(properties.displayName), tostring(properties.metadata.displayName))
| extend statusCode = tostring(properties.status.code)
| extend statusCause = tostring(properties.status.cause)
| extend statusDescription = tostring(properties.status.description)
| extend firstEvaluationDate = todatetime(properties.status.firstEvaluationDate)
| extend statusChangeDate = todatetime(properties.status.statusChangeDate)
| extend severity = tostring(properties.metadata.severity)
| extend description = tostring(properties.metadata.description)
| extend remediationDescription = tostring(properties.metadata.remediationDescription)
| extend assessmentType = tostring(properties.metadata.assessmentType)
| extend implementationEffort = tostring(properties.metadata.implementationEffort)
| extend userImpact = tostring(properties.metadata.userImpact)
| extend resourceSource = coalesce(tostring(properties.resourceDetails.source), tostring(properties.resourceDetails.Source))
| extend portalLink = tostring(properties.links.azurePortalUri)
| extend policyDefinitionId = tostring(properties.metadata.policyDefinitionId)
| extend cvesDetails = tostring(properties.additionalData.CvesDetails)
| project id, name, resourceId, resourceType, resourceDetails, additionalData, cvesDetails, recommendationName, statusCode, statusCause, statusDescription, firstEvaluationDate, statusChangeDate, severity, description, remediationDescription, assessmentType, implementationEffort, userImpact, resourceSource, portalLink, policyDefinitionId, properties
| order by id asc
KQL,
                'options' => [
                    '$top' => self::PAGE_SIZE,
                    'resultFormat' => 'objectArray',
                ],
            ];

            if ($skipToken !== null) {
                $payload['options']['$skipToken'] = $skipToken;
            }

            $response = $this->postWithGatewayRetry(
                'https://management.azure.com/providers/Microsoft.ResourceGraph/resources?api-version=' . self::API_VERSION,
                $payload,
            )->throw();

            $page = $response->json();
            if (! is_array($page) || ! is_array($page['data'] ?? null)) {
                throw new RuntimeException('Invalid Azure security Resource Graph response.');
            }

            foreach ($page['data'] as $assessment) {
                if (! is_array($assessment) || ! is_string($assessment['id'] ?? null)) {
                    continue;
                }

                $stats['discovered']++;
                $assessmentId = $assessment['id'];
                $seen[] = $assessmentId;
                $stats[$this->syncOne($assessment, $subscriptionId, $syncTimestamp)]++;
            }

            $next = $page['$skipToken'] ?? null;
            $skipToken = is_string($next) && $next !== '' ? $next : null;
        } while ($skipToken !== null);

        $query = AzureSecurityAssessment::query()->where('subscription_id', $subscriptionId);
        $removed = ($seen === []
            ? (clone $query)
            : (clone $query)->whereNotIn('assessment_id', $seen))
            ->get();

        $stats['deleted'] = $removed->count();

        foreach ($removed as $assessment) {
            try {
                app(NotificationRuleService::class)->trigger('azure.recommendation.removed', [
                    'recommendation_id' => $assessment->recommendation_id,
                    'recommendation_name' => $assessment->recommendation_name,
                    'category' => is_array($assessment->categories) ? implode(', ', $assessment->categories) : null,
                    'severity' => $assessment->severity,
                    'resource_id' => $assessment->resource_id,
                    'resource_name' => null,
                    'subscription_id' => $subscriptionId,
                    'subscription_name' => AzureSubscription::query()->where('subscription_id', $subscriptionId)->value('display_name'),
                    'occurred_at' => now()->toIso8601String(),
                ]);
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        if ($seen === []) {
            $query->delete();
        } else {
            $query->whereNotIn('assessment_id', $seen)->delete();
        }

        return $stats;
    }

    /**
     * Retry only transient Azure gateway responses for security assessments.
     * Certificate verification remains enabled by the shared Azure HTTP client.
     */
    private function postWithGatewayRetry(string $url, array $payload): Response
    {
        $retryableStatuses = [502, 503, 504];
        $maxAttempts = 4;

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            $response = $this->azure->post($url, $payload);

            if (! in_array($response->status(), $retryableStatuses, true) || $attempt === $maxAttempts) {
                return $response;
            }

            usleep($attempt * 500000);
        }

        throw new RuntimeException('Azure security assessment request exhausted its retry attempts.');
    }

    private function syncOne(array $assessment, string $subscriptionId, Carbon $syncTimestamp): string
    {
        $properties = is_array($assessment['properties'] ?? null) ? $assessment['properties'] : [];
        $resourceDetails = is_array($assessment['resourceDetails'] ?? null)
            ? $assessment['resourceDetails']
            : (is_array($properties['resourceDetails'] ?? null) ? $properties['resourceDetails'] : []);
        $additionalData = is_array($assessment['additionalData'] ?? null)
            ? $assessment['additionalData']
            : (is_array($properties['additionalData'] ?? null) ? $properties['additionalData'] : []);

        $resourceId = $this->firstString([
            $assessment['resourceId'] ?? null,
            $resourceDetails['id'] ?? null,
            $resourceDetails['Id'] ?? null,
            $resourceDetails['resourceId'] ?? null,
            $resourceDetails['ResourceId'] ?? null,
            $resourceDetails['resourceID'] ?? null,
            $additionalData['AzureResourceId'] ?? null,
            $additionalData['azureResourceId'] ?? null,
            $additionalData['resourceId'] ?? null,
            $additionalData['ResourceId'] ?? null,
            $additionalData['resourceID'] ?? null,
        ]);

        $metadata = is_array($properties['metadata'] ?? null) ? $properties['metadata'] : [];

        $attributes = [
            'assessment_id' => (string) $assessment['id'],
            'subscription_id' => $subscriptionId,
            'resource_id' => $resourceId,
            'recommendation_id' => $this->stringOrNull($assessment['name'] ?? null),
            'recommendation_name' => $this->firstString([
                $assessment['recommendationName'] ?? null,
                $assessment['name'] ?? null,
                $metadata['displayName'] ?? null,
            ]),
            'state' => $this->firstString([$assessment['statusCode'] ?? null, $properties['status']['code'] ?? null]) ?? 'Unhealthy',
            'severity' => $this->firstString([$assessment['severity'] ?? null, $metadata['severity'] ?? null]),
            'description' => $this->firstString([$assessment['description'] ?? null, $metadata['description'] ?? null]),
            'remediation_description' => $this->firstString([$assessment['remediationDescription'] ?? null, $metadata['remediationDescription'] ?? null]),
            'assessment_type' => $this->firstString([$assessment['assessmentType'] ?? null, $metadata['assessmentType'] ?? null]),
            'implementation_effort' => $this->firstString([$assessment['implementationEffort'] ?? null, $metadata['implementationEffort'] ?? null]),
            'resource_source' => $this->firstString([$assessment['resourceSource'] ?? null, $resourceDetails['source'] ?? null, $resourceDetails['Source'] ?? null]),
            'policy_definition_id' => $this->firstString([$assessment['policyDefinitionId'] ?? null, $metadata['policyDefinitionId'] ?? null]),
            'categories' => $this->metadataArray($metadata['categories'] ?? null),
            'threats' => $this->metadataArray($metadata['threats'] ?? null),
            'cves' => $this->extractCves($assessment, $properties, $additionalData, $metadata),
            'user_impact' => $this->firstString([$assessment['userImpact'] ?? null, $metadata['userImpact'] ?? null]),
            'status_cause' => $this->firstString([$assessment['statusCause'] ?? null, $properties['status']['cause'] ?? null]),
            'status_description' => $this->firstString([$assessment['statusDescription'] ?? null, $properties['status']['description'] ?? null]),
            'first_evaluated_at' => $this->dateOrNull($assessment['firstEvaluationDate'] ?? null),
            'status_changed_at' => $this->dateOrNull($assessment['statusChangeDate'] ?? null),
            'discovered_at' => $syncTimestamp,
            'portal_link' => $this->firstString([$assessment['portalLink'] ?? null, $properties['links']['azurePortalUri'] ?? null]),
            'synced_at' => $syncTimestamp,
        ];

        $existing = AzureSecurityAssessment::query()->where('assessment_id', $attributes['assessment_id'])->first();
        if ($existing === null) {
            AzureSecurityAssessment::query()->create($attributes);

            try {
                app(NotificationRuleService::class)->trigger('azure.recommendation.detected', [
                    'recommendation_id' => $attributes['recommendation_id'],
                    'recommendation_name' => $attributes['recommendation_name'],
                    'category' => is_array($attributes['categories']) ? implode(', ', $attributes['categories']) : null,
                    'severity' => $attributes['severity'],
                    'resource_id' => $attributes['resource_id'],
                    'resource_name' => null,
                    'subscription_id' => $subscriptionId,
                    'subscription_name' => AzureSubscription::query()->where('subscription_id', $subscriptionId)->value('display_name'),
                    'occurred_at' => now()->toIso8601String(),
                ]);
            } catch (\Throwable $exception) {
                report($exception);
            }

            return 'created';
        }

        // Preserve the first time this application discovered the assessment.
        // Azure's firstEvaluationDate remains the preferred age source when present.
        $attributes['discovered_at'] = $existing->discovered_at ?? $syncTimestamp;

        $changed = false;
        foreach ($attributes as $key => $value) {
            if ($key === 'synced_at') {
                continue;
            }
            if ($existing->getAttribute($key) != $value) {
                $changed = true;
                break;
            }
        }

        $existing->forceFill($attributes)->saveQuietly();
        return $changed ? 'updated' : 'unchanged';
    }

    private function extractCves(array $assessment, array $properties, array $additionalData, array $metadata): ?array
    {
        $values = [];

        foreach ([
            $assessment['cvesDetails'] ?? null,
            $additionalData['CvesDetails'] ?? null,
            $additionalData['cvesDetails'] ?? null,
            $additionalData['cves'] ?? null,
            $additionalData['CVEs'] ?? null,
            $additionalData['cve'] ?? null,
            $additionalData['CVE'] ?? null,
            $metadata['cves'] ?? null,
            $metadata['CVEs'] ?? null,
            $metadata['cve'] ?? null,
            $metadata['CVE'] ?? null,
        ] as $value) {
            $this->collectCveValues($value, $values);
        }

        $json = json_encode($properties, JSON_UNESCAPED_SLASHES);
        if (is_string($json)) {
            preg_match_all('/CVE-\d{4}-\d{4,7}/i', $json, $matches);
            $values = array_merge($values, $matches[0] ?? []);
        }

        $cves = [];
        foreach ($values as $value) {
            if (! is_string($value)) {
                continue;
            }

            preg_match_all('/CVE-\d{4}-\d{4,7}/i', $value, $matches);
            foreach ($matches[0] ?? [] as $cve) {
                $cves[] = strtoupper($cve);
            }
        }

        $cves = array_values(array_unique($cves));
        return $cves === [] ? null : $cves;
    }

    private function collectCveValues(mixed $value, array &$values): void
    {
        if (is_string($value)) {
            $values[] = $value;
            return;
        }

        if (! is_array($value)) {
            return;
        }

        foreach ($value as $key => $item) {
            if (is_string($item)) {
                $values[] = $item;
                continue;
            }

            if (is_array($item)) {
                foreach (['cveId', 'CveId', 'CVEId', 'id', 'name'] as $idKey) {
                    if (is_string($item[$idKey] ?? null)) {
                        $values[] = $item[$idKey];
                    }
                }

                $this->collectCveValues($item, $values);
            }

            if (is_string($key) && preg_match('/CVE-\d{4}-\d{4,7}/i', $key) === 1) {
                $values[] = $key;
            }
        }
    }

    private function metadataArray(mixed $value): ?array
    {
        if (! is_array($value)) {
            return null;
        }

        return array_values($value);
    }

    private function firstString(array $values): ?string
    {
        foreach ($values as $value) {
            if (is_string($value) && trim($value) !== '') {
                return trim($value);
            }
        }

        return null;
    }

    private function stringOrNull(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }

    private function dateOrNull(mixed $value): ?Carbon
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }
}
