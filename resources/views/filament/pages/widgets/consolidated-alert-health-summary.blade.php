<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">Subscription Health Summary</x-slot>
        <x-slot name="description">
            Current active alerts across subscriptions you can access. Critical means at least one Sev0; Warning means at least one Sev1 and no Sev0.
        </x-slot>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] divide-y divide-gray-200 text-sm dark:divide-white/10">
                <thead>
                    <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                        <th class="whitespace-nowrap px-3 py-3">Subscription</th>
                        <th class="px-3 py-3">Health</th>
                        @foreach (['Sev0', 'Sev1', 'Sev2', 'Sev3', 'Sev4'] as $severity)
                            <th class="px-3 py-3 text-right">{{ $severity }}</th>
                        @endforeach
                        <th class="px-3 py-3 text-right">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                    @forelse ($health_rows as $row)
                        <tr class="text-gray-700 dark:text-gray-200">
                            <td class="max-w-[260px] truncate px-3 py-3 font-medium" title="{{ $row['display_name'] }}">
                                {{ $row['display_name'] }}
                            </td>
                            <td class="whitespace-nowrap px-3 py-3">
                                @php
                                    $healthColor = match ($row['health']) {
                                        'critical' => 'danger',
                                        'warning' => 'warning',
                                        'healthy' => 'success',
                                        default => 'gray',
                                    };
                                @endphp
                                <x-filament::badge :color="$healthColor">
                                    {{ $row['health_label'] }}
                                </x-filament::badge>
                            </td>
                            @foreach (['Sev0', 'Sev1', 'Sev2', 'Sev3', 'Sev4'] as $severity)
                                <td class="px-3 py-3 text-right tabular-nums">{{ number_format($row['counts'][$severity]) }}</td>
                            @endforeach
                            <td class="px-3 py-3 text-right font-semibold tabular-nums">{{ number_format($row['total']) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-3 py-8 text-center text-gray-500 dark:text-gray-400">
                                No subscriptions with alert access are available in this scope.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>

    <div class="mt-6">
        <x-filament::section>
            <x-slot name="heading">Top Affected Subscriptions by Severity</x-slot>
            <x-slot name="description">Top five subscriptions for each severity, ranked by currently active alert count.</x-slot>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-5">
                @foreach (['Sev0', 'Sev1', 'Sev2', 'Sev3', 'Sev4'] as $severity)
                    @php
                        $severityColor = match ($severity) {
                            'Sev0' => 'danger',
                            'Sev1' => 'warning',
                            'Sev2' => 'warning',
                            'Sev3' => 'info',
                            default => 'gray',
                        };
                    @endphp
                    <div class="rounded-xl border border-gray-200 p-4 dark:border-white/10">
                        <div class="mb-3 flex items-center justify-between gap-2">
                            <x-filament::badge :color="$severityColor">{{ $severity }}</x-filament::badge>
                            <span class="text-xs text-gray-500 dark:text-gray-400">Top 5</span>
                        </div>
                        <ol class="space-y-3">
                            @forelse ($rankings[$severity] as $index => $row)
                                <li class="flex items-start justify-between gap-3">
                                    <div class="flex min-w-0 items-start gap-2">
                                        <span class="text-xs font-semibold text-gray-400">{{ $index + 1 }}.</span>
                                        <span class="break-words text-sm text-gray-700 dark:text-gray-200" title="{{ $row['display_name'] }}">
                                            {{ $row['display_name'] }}
                                        </span>
                                    </div>
                                    <span class="shrink-0 text-sm font-semibold tabular-nums text-gray-950 dark:text-white">
                                        {{ number_format($row['counts'][$severity]) }}
                                    </span>
                                </li>
                            @empty
                                <li class="text-sm text-gray-500 dark:text-gray-400">No active alerts</li>
                            @endforelse
                        </ol>
                    </div>
                @endforeach
            </div>
        </x-filament::section>
    </div>
</x-filament-widgets::widget>
