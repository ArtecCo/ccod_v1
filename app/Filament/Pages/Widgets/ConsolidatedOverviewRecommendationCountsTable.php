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

        return AzureSecurityAssessment::query()
            ->select('subscription_id')
            ->selectRaw('MIN(id) AS id')
            ->selectRaw("SUM(CASE WHEN LOWER(severity) = 'critical' THEN 1 ELSE 0 END) AS critical_count")
            ->selectRaw("SUM(CASE WHEN LOWER(severity) = 'high' THEN 1 ELSE 0 END) AS high_count")
            ->selectRaw('COUNT(*) AS total_count')
            ->whereIn('subscription_id', $ids)
            ->where('state', 'Unhealthy')
            ->whereIn(DB::raw('LOWER(severity)'), ['critical', 'high'])
            ->groupBy('subscription_id')
            ->with('subscription:subscription_id,display_name')
            ->orderByDesc('total_count');
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('subscription.display_name')->label('Subscription')->searchable()->weight('medium'),
                TextColumn::make('critical_count')->label('Critical')->badge()->color(fn ($state): string => (int) $state > 0 ? 'danger' : 'gray'),
                TextColumn::make('high_count')->label('High')->badge()->color(fn ($state): string => (int) $state > 0 ? 'warning' : 'gray'),
                TextColumn::make('total_count')->label('Total Critical + High')->sortable(),
            ])
            ->recordUrl(fn (AzureSecurityAssessment $record): string => AzureSubscriptionResource::getUrl('view', ['record' => $record->subscription_id]))
            ->paginated([10, 25, 50])->defaultPaginationPageOption(10)->striped(false);
    }
}
