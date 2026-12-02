<?php

declare(strict_types=1);

namespace App\Filament\Pages\Widgets;

use App\Filament\Resources\AzureSubscriptions\AzureSubscriptionResource;
use App\Models\AzureSecurityAssessment;
use App\Models\AzureSubscription;
use App\Models\User;
use App\Services\AccessAuthorizationService;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class ConsolidatedOverviewRecommendationCountsTable extends TableWidget
{
    protected static bool $isLazy = true;

    protected static ?string $pollingInterval = '10s';

    protected int | string | array $columnSpan = 'full';

    protected function getTableHeading(): ?string
    {
        return 'Critical and High Recommendations by Subscription';
    }

    protected function getTableQuery(): Builder
    {
        $user = auth()->guard('web')->user();
        abort_unless($user instanceof User, 403);

        $authorization = app(AccessAuthorizationService::class);
        $ids = $authorization->accessibleSubscriptionQuery($user)->get()
            ->filter(fn (AzureSubscription $subscription): bool => $authorization->hasPermission($user, 'security.view', $subscription))
            ->pluck('subscription_id')->all();

        return AzureSubscription::query()
            ->select(['subscription_id', 'display_name'])
            ->whereIn('subscription_id', $ids)
            ->selectSub(
                AzureSecurityAssessment::query()
                    ->selectRaw('COUNT(*)')
                    ->whereRaw('BINARY azure_security_assessments.subscription_id = BINARY azure_subscriptions.subscription_id')
                    ->where('state', 'Unhealthy')
                    ->whereRaw("LOWER(severity) = 'critical'"),
                'critical_count',
            )
            ->selectSub(
                AzureSecurityAssessment::query()
                    ->selectRaw('COUNT(*)')
                    ->whereRaw('BINARY azure_security_assessments.subscription_id = BINARY azure_subscriptions.subscription_id')
                    ->where('state', 'Unhealthy')
                    ->whereRaw("LOWER(severity) = 'high'"),
                'high_count',
            )
            ->selectSub(
                AzureSecurityAssessment::query()
                    ->selectRaw('COUNT(*)')
                    ->whereRaw('BINARY azure_security_assessments.subscription_id = BINARY azure_subscriptions.subscription_id')
                    ->where('state', 'Unhealthy')
                    ->whereIn(DB::raw('LOWER(severity)'), ['critical', 'high']),
                'total_count',
            )
            ->orderByDesc('total_count')
            ->orderBy('display_name');
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('display_name')->label('Subscription')->searchable()->weight('medium'),
                TextColumn::make('critical_count')->label('Critical')->badge()->color(fn ($state): string => (int) $state > 0 ? 'danger' : 'gray'),
                TextColumn::make('high_count')->label('High')->badge()->color(fn ($state): string => (int) $state > 0 ? 'warning' : 'gray'),
                TextColumn::make('total_count')->label('Total Critical + High')->sortable(),
            ])
            ->recordUrl(fn (AzureSecurityAssessment $record): string => AzureSubscriptionResource::getUrl('view', ['record' => $record->subscription_id]))
            ->paginated([10, 25, 50])->defaultPaginationPageOption(10)->striped(false);
    }
}
