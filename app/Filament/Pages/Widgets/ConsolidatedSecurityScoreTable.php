<?php

declare(strict_types=1);

namespace App\Filament\Pages\Widgets;

use App\Models\AzureSecurityScore;
use App\Models\AzureSubscription;
use App\Models\User;
use App\Services\AccessAuthorizationService;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;

class ConsolidatedSecurityScoreTable extends TableWidget
{
    #[Url(as: 'scope', history: true)]
    public string $filter = 'all';

    protected static bool $isLazy = true;
    protected static ?string $pollingInterval = '10s';
    protected int | string | array $columnSpan = 'full';

    protected function getTableHeading(): ?string
    {
        return 'Subscription Security Overview';
    }

    protected function getTableQuery(): Builder
    {
        $user = auth()->guard('web')->user();
        abort_unless($user instanceof User, 403);

        $authorization = app(AccessAuthorizationService::class);
        $subscriptions = $authorization->accessibleSubscriptionQuery($user);

        if (preg_match('/^project:(\\d+)$/', $this->filter, $matches) === 1) {
            $subscriptions->whereHas('projects', fn (Builder $query): Builder => $query->whereKey((int) $matches[1]));
        } elseif (preg_match('/^business_unit:(\\d+)$/', $this->filter, $matches) === 1) {
            $subscriptions->whereHas('projects', fn (Builder $query): Builder => $query->where('business_unit_id', (int) $matches[1]));
        } elseif ($this->filter !== 'all') {
            abort(403);
        }

        $ids = $subscriptions->get()
            ->filter(fn (AzureSubscription $subscription): bool => $authorization->hasPermission($user, 'security.view', $subscription))
            ->pluck('subscription_id')->all();

        $latestScore = fn (string $column) => AzureSecurityScore::query()
            ->select($column)
            ->whereColumn('azure_security_scores.subscription_id', 'azure_subscriptions.subscription_id')
            ->orderByDesc('captured_at')
            ->orderByDesc('id')
            ->limit(1);

        return AzureSubscription::query()
            ->whereIn('subscription_id', $ids)
            ->select('azure_subscriptions.*')
            ->selectSub($latestScore('percentage_score'), 'latest_security_score')
            ->selectSub($latestScore('captured_at'), 'latest_security_score_at')
            ->withCount(['securityAssessments as unhealthy_recommendations_count' => fn (Builder $query): Builder => $query->where('state', 'Unhealthy')])
            ->orderBy('display_name');
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('display_name')->label('Subscription')->searchable()->sortable()->weight('medium'),
                TextColumn::make('latest_security_score')
                    ->label('Security Score')
                    ->state(fn (AzureSubscription $record): ?float => $record->latest_security_score !== null ? (float) $record->latest_security_score : null)
                    ->formatStateUsing(fn ($state): string => $state === null ? '—' : number_format($state, 2) . '%')
                    ->badge()
                    ->color(fn ($state): string => $state === null ? 'gray' : ((float) $state < 80 ? 'danger' : 'success'))
                    ->sortable(query: fn (Builder $query, string $direction): Builder => $query->orderBy('latest_security_score', $direction)),
                TextColumn::make('unhealthy_recommendations_count')
                    ->label('Unhealthy Recommendations')
                    ->sortable(query: fn (Builder $query, string $direction): Builder => $query->orderBy('unhealthy_recommendations_count', $direction)),
                TextColumn::make('latest_security_score_at')->label('Last Captured')->dateTime('d M Y, H:i')->placeholder('—')->sortable(),
            ])
            ->defaultSort('display_name')
            ->paginated([10, 25, 50])
            ->defaultPaginationPageOption(25)
            ->striped()
            ->recordActions([]);
    }
}
