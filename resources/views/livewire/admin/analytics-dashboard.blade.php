<div class="admin-page">
    <!-- Header -->
    <div class="admin-header">
        <div>
            <div class="flex items-center gap-2">
                <div class="size-2 rounded-full bg-brand-red animate-pulse"></div>
                <p class="app-label text-brand-red">{{ __('System Telemetry') }}</p>
            </div>
            <h1 class="app-page-title mt-3">{{ __('Application Analytics') }}</h1>
            <p class="app-page-copy mt-2">{{ __('Daily traffic counts in UTC.') }}</p>
        </div>

        @php
            $posterData = [
                'name' => config('app.name', 'Malaysia Holiday API'),
                'period' => match ($timeframe) {
                    'today' => __('Today'),
                    '30days' => __('Last 30 days'),
                    'month' => __('This month'),
                    'year' => __('This year'),
                    'all' => __('All time'),
                    'custom' => $appliedStartDate.' – '.$appliedEndDate,
                    default => __('Last 7 days'),
                },
                'requests' => $totalRequests,
                'apiRequests' => $apiRequests,
                'lifetimeApiRequests' => $lifetimeApiRequests,
                'chart' => $chartData,
            ];
        @endphp

        <div class="flex flex-wrap items-center gap-3">
            <div data-analytics-poster='@json($posterData)'>
                <flux:button type="button" icon="arrow-down-tray">{{ __('Download poster') }}</flux:button>
            </div>

            <div class="flex flex-wrap rounded-lg border border-app-outline bg-app-surface-low/30 p-1">
                @foreach (['today' => __('Today'), '7days' => __('7 Days'), '30days' => __('30 Days'), 'month' => __('This Month'), 'year' => __('This Year'), 'all' => __('All Time')] as $value => $label)
                    <button
                        type="button"
                        wire:key="period-{{ $value }}"
                        wire:click="$set('timeframe', '{{ $value }}')"
                        aria-pressed="{{ $timeframe === $value ? 'true' : 'false' }}"
                        @class([
                            'px-3 py-1.5 rounded-md text-xs font-semibold transition-all cursor-pointer',
                            'bg-brand-red text-white shadow-sm' => $timeframe === $value,
                            'text-app-copy-muted hover:text-app-copy' => $timeframe !== $value,
                        ])
                    >
                        {{ $label }}
                    </button>
                @endforeach
                <button
                    type="button"
                    wire:click="openCustomRange"
                    aria-expanded="{{ $isCustomRangeOpen ? 'true' : 'false' }}"
                    @class([
                        'px-3 py-1.5 rounded-md text-xs font-semibold transition-all cursor-pointer',
                        'bg-brand-red text-white shadow-sm' => $timeframe === 'custom',
                        'text-app-copy-muted hover:text-app-copy' => $timeframe !== 'custom',
                    ])
                >
                    {{ __('Time Range') }}
                </button>
            </div>
        </div>
    </div>

    @if ($isCustomRangeOpen)
        <form wire:submit="applyCustomRange" class="app-section flex flex-col gap-4 sm:flex-row sm:items-end">
            <div class="grid flex-1 gap-4 sm:grid-cols-2">
                <flux:input wire:model="customStartDate" type="date" :label="__('From')" max="{{ now()->toDateString() }}" />
                <flux:input wire:model="customEndDate" type="date" :label="__('To')" max="{{ now()->toDateString() }}" />
            </div>
            <div class="flex gap-2">
                <flux:button type="submit" variant="primary">{{ __('Apply Range') }}</flux:button>
                <flux:button type="button" wire:click="$set('isCustomRangeOpen', false)">{{ __('Cancel') }}</flux:button>
            </div>
        </form>
    @endif

    <div class="grid gap-6 md:grid-cols-3">
        @foreach ([
            ['total', __('Recorded Requests'), $totalRequests, 'server'],
            ['api', __('Recorded API Requests'), $apiRequests, 'code-bracket-square'],
            ['lifetime', __('All-Time Recorded API Requests'), $lifetimeApiRequests, 'clock'],
        ] as [$key, $label, $count, $icon])
            <div class="admin-stat-card group" wire:key="stat-{{ $key }}">
                <div class="absolute -right-4 -top-4 text-brand-navy/5 transition-transform group-hover:scale-110 group-hover:text-brand-navy/10 dark:text-white/5 dark:group-hover:text-white/10">
                    <flux:icon :name="$icon" class="size-24" />
                </div>
                <div class="relative z-10">
                    <p class="app-label">{{ $label }}</p>
                    <p class="mt-4 text-4xl font-extrabold tracking-tight text-brand-navy dark:text-white">
                        {{ $count === null ? '—' : number_format($count) }}
                    </p>
                </div>
            </div>
        @endforeach
    </div>

    <section class="app-section relative">
        <h2 class="text-lg font-bold text-brand-navy dark:text-white">{{ __('API Traffic Volume') }}</h2>
        <p class="app-page-copy mt-1 text-xs">{{ __('Dashed markers indicate periods with no available API count. Recorded totals may cover only part of a period.') }}</p>

        @if ($chartData === [])
            <p class="app-page-copy mt-6">{{ __('No traffic records are available.') }}</p>
        @else
            @php($maxVal = max(1, ...array_values($chartData)))
            <div class="overflow-x-auto">
                <div class="mt-8 flex h-48 items-end gap-1 border-b border-app-outline pb-2 sm:gap-2">
                    @foreach ($chartData as $label => $count)
                        <div class="group relative flex h-full min-w-10 flex-1 flex-col items-center justify-end" wire:key="chart-{{ $label }}">
                            <div class="pointer-events-none absolute -top-2 z-20 scale-0 whitespace-nowrap rounded bg-brand-navy px-2 py-1 text-[10px] font-bold text-white group-hover:scale-100 dark:bg-white dark:text-brand-navy">
                                {{ $count === null ? __('Unavailable') : number_format($count) }}
                            </div>

                            @if ($count === null)
                                <div class="w-full border-t border-dashed border-app-outline" aria-hidden="true"></div>
                            @else
                                <div
                                    class="w-full rounded-t bg-gradient-to-t from-brand-red/60 to-brand-red shadow-xs"
                                    style="height: {{ max($count / $maxVal * 100, 2.5) }}%;"
                                    aria-hidden="true"
                                ></div>
                            @endif

                            <span class="mt-2 w-full truncate text-center text-[9px] font-bold text-app-copy-muted" title="{{ $label }} · {{ $count === null ? __('Unavailable') : number_format($count) }}">
                                {{ $label }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </section>

    <p class="app-page-copy text-sm">{{ __('Historical milestone: the API surpassed 1 million cumulative requests. Earlier records are incomplete, so this milestone is reported separately.') }}</p>
</div>
