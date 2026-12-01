<?php

declare(strict_types=1);

namespace App\Filament\Pages\Widgets;

use App\Models\AzureSubscription;
use App\Models\User;
use App\Services\AccessAuthorizationService;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;

class ConsolidatedAlertHealthTable extends TableWidget
{
    #[Url(as: 'scope', history: true)]
    public string $filter = 'all';

    protected static bool $isLazy = true;

    protected static ?string $pollingInterval = '10s';

    protected int | string | array $columnSpan = 'full';

    protected function getTableHeading(): ?string
    {
        return 'Subscription Alert Health and Severity Rankings';
    }

    protected function getTableQuery(): Builder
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

        $authorizedIds = $subscriptions->get()
            ->filter(fn (AzureSubscription $subscription): bool => $authorization->hasPermission($user, 'alerts.view', $subscription))
            ->pluck('subscription_id')
            ->all();

        return AzureSubscription::query()
            ->whereIn('subscription_id', $authorizedIds)
            ->withCount([
                'alerts',
                'alerts as sev0_count' => fn (Builder $query): Builder => $query->where('severity', 'Sev0'),
                'alerts as sev1_count' => fn (Builder $query): Builder => $query->where('severity', 'Sev1'),
                'alerts as sev2_count' => fn (Builder $query): Builder => $query->where('severity', 'Sev2'),
                'alerts as sev3_count' => fn (Builder $query): Builder => $query->where('severity', 'Sev3'),
                'alerts as sev4_count' => fn (Builder $query): Builder => $query->where('severity', 'Sev4'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('display_name')
                    ->label('Subscription')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                TextColumn::make('health')
                    ->label('Health')
                    ->state(fn (AzureSubscription $record): string => $record->sev0_count > 0
                        ? 'Critical'
                        : ($record->sev1_count > 0
                            ? 'Warning'
                            : (($record->alerts_count ?? 0) > 0 ? 'Healthy' : 'No active alerts')))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Critical' => 'danger',
                        'Warning' => 'warning',
                        'Healthy' => 'success',
                        default => 'gray',
                    }),
                TextColumn::make('sev0_count')->label('Sev0')->numeric()->sortable(),
                TextColumn::make('sev1_count')->label('Sev1')->numeric()->sortable(),
                TextColumn::make('sev2_count')->label('Sev2')->numeric()->sortable(),
                TextColumn::make('sev3_count')->label('Sev3')->numeric()->sortable(),
                TextColumn::make('sev4_count')->label('Sev4')->numeric()->sortable(),
                TextColumn::make('alerts_count')->label('Total')->numeric()->sortable(),
            ])
            ->filters([
                SelectFilter::make('health')
                    ->options([
                        'critical' => 'Critical',
                        'warning' => 'Warning',
                        'healthy' => 'Healthy',
                        'none' => 'No active alerts',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return match ($data['value'] ?? null) {
                            'critical' => $query->has('alerts', '>', 0)->whereHas('alerts', fn (Builder $alerts): Builder => $alerts->where('severity', 'Sev0')),
                            'warning' => $query->whereDoesntHave('alerts', fn (Builder $alerts): Builder => $alerts->where('severity', 'Sev0'))
                                ->whereHas('alerts', fn (Builder $alerts): Builder => $alerts->where('severity', 'Sev1')),
                            'healthy' => $query->whereDoesntHave('alerts', fn (Builder $alerts): Builder => $alerts->whereIn('severity', ['Sev0', 'Sev1']))
                                ->whereHas('alerts'),
                            'none' => $query->doesntHave('alerts'),
                            default => $query,
                        };
                    }),
            ])
            ->defaultSort('sev0_count', 'desc')
            ->paginated([10, 25, 50])
            ->defaultPaginationPageOption(25)
            ->enforcePaginationPageOptions()
            ->striped()
            ->recordActions([]);
    }
}
