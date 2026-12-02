<?php

declare(strict_types=1);

namespace App\Filament\Pages\Widgets;

use App\Filament\Resources\AzureSubscriptions\AzureSubscriptionResource;
use App\Models\AzureSecurityScore;
use App\Models\AzureSubscription;
use App\Models\User;
use App\Services\AccessAuthorizationService;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class ConsolidatedOverviewLowSecurityTable extends TableWidget
{
    protected static bool $isLazy = true;

    protected static ?string $pollingInterval = '10s';

    protected int | string | array $columnSpan = 'full';

    protected function getTableHeading(): ?string
    {
        return 'Subscriptions with Security Score Below 80%';
    }

    protected function getTableQuery(): Builder
    {
        $user = auth()->guard('web')->user();
        abort_unless($user instanceof User, 403);

        $authorization = app(AccessAuthorizationService::class);
        $ids = $authorization->accessibleSubscriptionQuery($user)->get()
            ->filter(fn (AzureSubscription $subscription): bool => $authorization->hasPermission($user, 'security.view', $subscription))
            ->pluck('subscription_id')->all();

        $latestScore = fn (string $column) => AzureSecurityScore::query()
            ->select($column)
            ->whereColumn('azure_security_scores.subscription_id', 'azure_subscriptions.subscription_id')
            ->orderByDesc('captured_at')->orderByDesc('id')->limit(1);

        return AzureSubscription::query()
            ->whereIn('subscription_id', $ids)
            ->select('azure_subscriptions.*')
            ->selectSub($latestScore('percentage_score'), 'latest_security_score')
            ->selectSub($latestScore('captured_at'), 'latest_security_score_at')
            ->whereHas('securityScores')
            ->whereRaw('(' . $latestScore('percentage_score')->toSql() . ') < 80', $latestScore('percentage_score')->getBindings())
            ->orderBy('latest_security_score');
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('display_name')->label('Subscription')->searchable()->weight('medium'),
                TextColumn::make('latest_security_score')->label('Security Score')
                    ->formatStateUsing(fn ($state): string => number_format((float) $state, 2) . '%')
                    ->badge()->color('danger')->sortable(),
                TextColumn::make('latest_security_score_at')->label('Last Captured')->dateTime('d M Y, H:i')->placeholder('—'),
            ])
            ->recordUrl(fn (AzureSubscription $record): string => AzureSubscriptionResource::getUrl('view', ['record' => $record]))
            ->defaultSort('latest_security_score')
            ->paginated([10, 25, 50])->defaultPaginationPageOption(10)->striped(false);
    }
}
