<?php

declare(strict_types=1);

namespace App\Filament\Pages\Widgets;

use App\Filament\Resources\AzureSecurityAssessments\AzureSecurityAssessmentResource;
use App\Models\AzureSecurityAssessment;
use App\Models\AzureSubscription;
use App\Models\User;
use App\Services\AccessAuthorizationService;
use Asignua\FilamentXlsxExport\Actions\XlsxExportAction;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;

class ConsolidatedSecurityRecommendationsTable extends TableWidget
{
    #[Url(as: 'scope', history: true)]
    public string $filter = 'all';

    public ?int $recommendationAgeBucket = null;

    protected static bool $isLazy = true;
    protected static ?string $pollingInterval = '10s';
    protected int | string | array $columnSpan = 'full';

    protected function getTableHeading(): ?string
    {
        return $this->recommendationAgeBucket === null
            ? 'All Unhealthy Recommendations'
            : 'Unhealthy Recommendations — ' . $this->recommendationAgeLabel();
    }

    #[On('filter-consolidated-recommendations-by-age')]
    public function filterRecommendationsByAge(int $bucket): void
    {
        if (! in_array($bucket, [0, 1, 2, 3, 4], true)) {
            return;
        }

        $this->recommendationAgeBucket = $this->recommendationAgeBucket === $bucket ? null : $bucket;
        $this->resetTable();
    }

    private function recommendationAgeLabel(): string
    {
        return ['0–7 days', '8–30 days', '31–60 days', '61–90 days', 'Over 90 days'][$this->recommendationAgeBucket] ?? '';
    }

    private function scopedSubscriptions(): \Illuminate\Database\Eloquent\Collection
    {
        $user = auth()->guard('web')->user();
        abort_unless($user instanceof User, 403);

        $authorization = app(AccessAuthorizationService::class);
        $subscriptions = $authorization->accessibleSubscriptionQuery($user);

        if (preg_match('/^project:(\d+)$/', $this->filter, $matches) === 1) {
            $subscriptions->whereHas('projects', fn (Builder $query): Builder => $query->whereKey((int) $matches[1]));
        } elseif (preg_match('/^business_unit:(\d+)$/', $this->filter, $matches) === 1) {
            $subscriptions->whereHas('projects', fn (Builder $query): Builder => $query->where('business_unit_id', (int) $matches[1]));
        } elseif ($this->filter !== 'all') {
            abort(403);
        }

        return $subscriptions->get()
            ->filter(fn (AzureSubscription $subscription): bool => $authorization->hasPermission($user, 'security.view', $subscription))
            ->values();
    }

    protected function getTableQuery(): Builder
    {
        $ids = $this->scopedSubscriptions()->pluck('subscription_id')->all();

        $query = AzureSecurityAssessment::query()
            ->whereIn('subscription_id', $ids)
            ->where('state', 'Unhealthy')
            ->with('subscription')
            ->orderByRaw("CASE LOWER(severity)
                WHEN 'critical' THEN 1
                WHEN 'high' THEN 2
                WHEN 'medium' THEN 3
                WHEN 'low' THEN 4
                ELSE 5
            END ASC")
            ->orderByDesc('synced_at');

        if ($this->recommendationAgeBucket === null) {
            return $query;
        }

        $now = now();
        $lowerExclusive = match ($this->recommendationAgeBucket) {
            0 => $now->copy()->subDays(8),
            1 => $now->copy()->subDays(31),
            2 => $now->copy()->subDays(61),
            3 => $now->copy()->subDays(91),
            default => null,
        };
        $upperInclusive = match ($this->recommendationAgeBucket) {
            1 => $now->copy()->subDays(8),
            2 => $now->copy()->subDays(31),
            3 => $now->copy()->subDays(61),
            4 => $now->copy()->subDays(91),
            default => null,
        };

        $query->whereRaw('COALESCE(first_evaluated_at, discovered_at) IS NOT NULL');

        if ($lowerExclusive !== null) {
            $query->whereRaw('COALESCE(first_evaluated_at, discovered_at) > ?', [$lowerExclusive]);
        }

        if ($upperInclusive !== null) {
            $query->whereRaw('COALESCE(first_evaluated_at, discovered_at) <= ?', [$upperInclusive]);
        }

        return $query;
    }

    public function table(Table $table): Table
    {
        return $table
            ->poll('10s')
            ->columns([
                TextColumn::make('recommendation_name')->label('Recommendation')->searchable()->sortable()->weight('medium')->wrap(),
                TextColumn::make('severity')->label('Severity')->badge()->color(fn (?string $state): string => match (strtolower((string) $state)) {
                    'critical', 'high' => 'danger',
                    'medium' => 'warning',
                    'low' => 'gray',
                    default => 'gray',
                })->sortable(query: fn (Builder $query, string $direction): Builder => $query
                    ->orderByRaw("CASE LOWER(severity)
                        WHEN 'critical' THEN 1
                        WHEN 'high' THEN 2
                        WHEN 'medium' THEN 3
                        WHEN 'low' THEN 4
                        ELSE 5
                    END {$direction}")),
                TextColumn::make('subscription.display_name')->label('Subscription')->searchable()->sortable(),
                TextColumn::make('resource_id')->label('Affected Resource')->formatStateUsing(fn (?string $state): string => $this->resourceName($state))->searchable()->limit(60),
                TextColumn::make('synced_at')->label('Last Synced')->dateTime('d M Y, H:i')->timezone('Asia/Kolkata')->sortable(),
                TextColumn::make('assessment_type')->label('Assessment Type')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('implementation_effort')->label('Effort')->badge()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('user_impact')->label('User Impact')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status_cause')->label('Status Cause')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('first_evaluated_at')->label('First Evaluated')->dateTime('d M Y, H:i')->placeholder('Not provided by Azure')->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('discovered_at')->label('First Discovered')->dateTime('d M Y, H:i')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('remediation_description')->label('Remediation')->limit(70)->wrap()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('portal_link')->label('Azure Portal')->url(fn (?string $state): ?string => $state)->openUrlInNewTab()->formatStateUsing(fn (?string $state): string => $state ? 'Open' : '—')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('severity')->options([
                    'Critical' => 'Critical',
                    'High' => 'High',
                    'Medium' => 'Medium',
                    'Low' => 'Low',
                ]),
                SelectFilter::make('resource_id')
                    ->label('Affected Resource')
                    ->searchable()
                    ->options(fn (): array => $this->filterOptions()['resource_id']),
                SelectFilter::make('assessment_type')
                    ->label('Assessment Type')
                    ->multiple()
                    ->options(fn (): array => $this->filterOptions()['assessment_type']),
                SelectFilter::make('implementation_effort')
                    ->label('Effort')
                    ->multiple()
                    ->options(fn (): array => $this->filterOptions()['implementation_effort']),
                SelectFilter::make('user_impact')
                    ->label('User Impact')
                    ->multiple()
                    ->options(fn (): array => $this->filterOptions()['user_impact']),
                SelectFilter::make('status_cause')
                    ->label('Status Cause')
                    ->multiple()
                    ->options(fn (): array => $this->filterOptions()['status_cause']),
            ])
            ->groups([
                Group::make('severity')->label('Severity'),
                Group::make('resource_id')->label('Affected Resource')->getTitleFromRecordUsing(fn (AzureSecurityAssessment $record): string => $this->resourceName($record->resource_id)),
                Group::make('recommendation_name')->label('Recommendation'),
                Group::make('assessment_type')->label('Assessment Type'),
            ])
            ->recordUrl(fn (AzureSecurityAssessment $record): string => AzureSecurityAssessmentResource::getUrl('view', [
                'subscription' => $record->subscription_id,
                'record' => $record,
            ]))
            ->recordActions([
                Action::make('view')
                    ->label('View')
                    ->icon('heroicon-o-eye')
                    ->url(fn (AzureSecurityAssessment $record): string => AzureSecurityAssessmentResource::getUrl('view', [
                        'subscription' => $record->subscription_id,
                        'record' => $record,
                    ])),
            ])
            ->toolbarActions([
                XlsxExportAction::make()->visible(fn (): bool => $this->canExport()),
            ])
            ->paginated([10, 25, 50])
            ->defaultPaginationPageOption(10)
            ->striped(false);
    }

    /**
     * @return array<string, array<string, string>>
     */
    private function filterOptions(): array
    {
        $ids = $this->scopedSubscriptions()->pluck('subscription_id')->all();
        $rows = AzureSecurityAssessment::query()
            ->whereIn('subscription_id', $ids)
            ->where('state', 'Unhealthy')
            ->distinct()
            ->get(['resource_id', 'assessment_type', 'implementation_effort', 'user_impact', 'status_cause']);

        $resourceIds = $rows->pluck('resource_id')
            ->filter(fn ($value): bool => is_string($value) && $value !== '')
            ->unique()
            ->mapWithKeys(fn (string $resourceId): array => [$resourceId => $this->resourceName($resourceId)])
            ->sort()
            ->all();

        $options = ['resource_id' => $resourceIds];

        foreach (['assessment_type', 'implementation_effort', 'user_impact', 'status_cause'] as $field) {
            $values = $rows->pluck($field)
                ->filter(fn ($value): bool => is_string($value) && $value !== '')
                ->unique()
                ->sort()
                ->values();

            $options[$field] = $values->mapWithKeys(fn (string $value): array => [$value => $value])->all();
        }

        return $options;
    }

    private function canExport(): bool
    {
        if (auth()->guard('developers')->user()?->is_active === true) {
            return true;
        }

        $user = auth()->guard('web')->user();
        if (! $user instanceof User) {
            return false;
        }

        $subscriptions = $this->scopedSubscriptions();
        if ($subscriptions->isEmpty()) {
            return false;
        }

        $authorization = app(AccessAuthorizationService::class);

        return $subscriptions->every(
            fn (AzureSubscription $subscription): bool => $authorization->hasPermission($user, 'security.export', $subscription),
        );
    }

    private function resourceName(?string $resourceId): string
    {
        if (! is_string($resourceId) || trim($resourceId) === '') {
            return '—';
        }

        $segments = array_values(array_filter(explode('/', trim($resourceId, '/')), static fn (string $segment): bool => $segment !== ''));

        return $segments !== [] ? (string) end($segments) : $resourceId;
    }
}
