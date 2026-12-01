<?php

declare(strict_types=1);

namespace App\Filament\Pages\Widgets;

use App\Filament\Pages\Widgets\Concerns\HasConsolidatedCostScope;
use App\Models\AzureSubscription;
use App\Models\BillingResource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;

class ConsolidatedSubscriptionCostTable extends TableWidget
{
    use HasConsolidatedCostScope;

    #[Url(as: 'scope', history: true)]
    public string $scopeFilter = 'all';

    protected static bool $isLazy = true;

    protected int | string | array $columnSpan = 'full';

    protected function getTableHeading(): ?string
    {
        return 'Cost by Subscription';
    }

    protected function getTableQuery(): Builder
    {
        $subscriptions = $this->authorizedCostSubscriptions($this->scopeFilter);
        $ids = $subscriptions->pluck('subscription_id')->all();

        $resourceCost = BillingResource::query()
            ->selectRaw('SUM(cost_eur)')
            ->whereColumn('billing_resources.subscription_id', 'azure_subscriptions.subscription_id')
            ->whereNotNull('cost_eur');

        return AzureSubscription::query()
            ->whereIn('subscription_id', $ids)
            ->select('azure_subscriptions.*')
            ->selectSub($resourceCost, 'total_cost_eur')
            ->withCount('billingResources');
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
                TextColumn::make('total_cost_eur')
                    ->label('Resource Cost')
                    ->money('EUR')
                    ->sortable(),
                TextColumn::make('billing_resources_count')
                    ->label('Resources')
                    ->numeric()
                    ->sortable(),
            ])
            ->defaultSort('total_cost_eur', 'desc')
            ->paginated([10, 25, 50])
            ->defaultPaginationPageOption(25)
            ->enforcePaginationPageOptions()
            ->striped()
            ->recordActions([]);
    }
}
