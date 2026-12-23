<div class="admin-page @container">
    <!-- Header -->
    <div class="admin-header">
        <div>
            <h1 class="app-page-title">{{ __('Application Analytics') }}</h1>
            <p class="app-page-copy mt-1">{{ __('API usage and performance · UTC') }}</p>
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
            <flux:button wire:click="export" icon="arrow-down-tray">{{ __('Export CSV') }}</flux:button>
            <div data-analytics-poster='@json($posterData)'>
                <flux:button type="button" icon="photo">{{ __('Download poster') }}</flux:button>
            </div>

            <div class="flex flex-wrap rounded-lg border border-app-outline bg-app-surface-low p-1">
                @foreach (['today' => __('Today'), '7days' => __('7 Days'), '30days' => __('30 Days'), 'month' => __('This Month'), 'year' => __('This Year'), 'all' => __('All Time')] as $value => $label)
                    <button
                        type="button"
                        wire:key="period-{{ $value }}"
                        wire:click="$set('timeframe', '{{ $value }}')"
                        aria-pressed="{{ $timeframe === $value ? 'true' : 'false' }}"
                        @class([
                            'px-3 py-1.5 rounded-md text-xs font-semibold transition-all cursor-pointer',
                            'bg-app-surface-card text-app-copy shadow-xs' => $timeframe === $value,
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
                        'bg-app-surface-card text-app-copy shadow-xs' => $timeframe === 'custom',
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

    <div class="grid grid-cols-2 gap-3 @3xl:grid-cols-4">
        @foreach ([
            ['requests', __('API requests'), 0, ''],
            ['average', __('Daily average'), 1, ''],
            ['latency', __('Avg. response'), 1, ' ms'],
            ['errorRate', __('Error rate'), 2, '%'],
        ] as [$key, $label, $precision, $suffix])
            @php
                $value = $stats[$key];
                $prior = $previous[$key] ?? null;
                $relative = in_array($key, ['requests', 'average']);
                $change = $value !== null && $prior !== null && (! $relative || $prior > 0)
                    ? round($relative ? ($value - $prior) * 100 / $prior : $value - $prior, $relative ? 1 : $precision)
                    : null;
            @endphp
            <div class="rounded-lg border border-app-outline p-4" wire:key="stat-{{ $key }}">
                <p class="text-sm text-app-copy-muted">{{ $label }}</p>
                <p class="mt-1 text-2xl font-semibold tracking-tight tabular-nums">{{ $value === null ? '—' : number_format($value, $precision).$suffix }}</p>
                <p class="mt-1 text-xs text-app-copy-muted">
                    @if ($value === null)
                        {{ __('No samples') }}
                    @elseif ($change !== null)
                        <span @class(['font-medium', 'text-teal-700 dark:text-teal-300' => $change && ($change > 0) === $relative, 'text-amber-700 dark:text-amber-300' => $change && ($change > 0) !== $relative])>{{ $change > 0 ? '+' : '' }}{{ $change }}{{ $relative ? '%' : ($key === 'latency' ? ' ms' : ' pp') }}</span>
                        {{ __('vs prior period') }}
                    @else
                        {{ $relative ? trans_choice(':count recorded day|:count recorded days', $stats['days']) : number_format($stats['samples']).__(' responses') }}
                    @endif
                </p>
            </div>
        @endforeach
    </div>
    @if ($comparison)
        <p class="text-xs text-app-copy-muted">{{ __('Compared with :period where data exists. Daily averages exclude missing days.', ['period' => $comparison]) }}</p>
    @endif

    <section class="app-section" aria-labelledby="traffic-title">
        @php
            $recorded = array_filter($chartData, 'is_int');
            $peak = $recorded ? max($recorded) : 0;
            $unit = 10 ** max(0, strlen((string) $peak) - 2);
            $step = (int) ceil($peak / (4 * $unit)) * $unit;
            $labelInterval = max(1, (int) ceil(count($chartData) / 7));
            $points = [];
            $segments = [];
            $segment = 0;
            foreach ($chartData as $label => $count) {
                $date = match (strlen((string) $label)) {
                    10 => \Illuminate\Support\Carbon::parse($label)->format('j M'),
                    7 => \Illuminate\Support\Carbon::parse($label.'-01')->format('M Y'),
                    default => (string) $label,
                };
                $x = (count($points) + 0.5) * 100 / count($chartData);
                $y = $count === null ? 100 : 100 - $count * 25 / $step;
                $points[] = compact('label', 'date', 'count', 'y');
                if ($count === null) {
                    $segment++;
                } else {
                    $segments[$segment][] = [$x, $y];
                }
            }
        @endphp
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 id="traffic-title" class="font-semibold tracking-tight">{{ __('API Traffic Volume') }}</h2>
                <div class="mt-1 flex items-center gap-1 text-xs text-app-copy-muted">
                    {{ __('Lifetime recorded API requests') }}: {{ $lifetimeApiRequests === null ? '—' : number_format($lifetimeApiRequests) }}
                    <flux:tooltip :content="__('The API surpassed 1 million cumulative requests. Earlier records are incomplete, so this milestone is reported separately.')">
                        <button type="button" aria-label="{{ __('Historical milestone') }}"><flux:icon.information-circle class="size-4" /></button>
                    </flux:tooltip>
                </div>
            </div>
            @if ($stats['peakDay'])
                <p class="text-sm text-app-copy-muted">{{ __('Peak day') }} · {{ \Illuminate\Support\Carbon::parse($stats['peakDay'])->format('j M Y') }} <strong class="ms-2 font-semibold text-app-copy">{{ number_format($stats['peakCount']) }}</strong></p>
            @endif
        </div>

        @if ($apiRequests === null)
            <p class="mt-5 rounded-md bg-app-surface-low/50 px-4 py-16 text-center text-sm text-app-copy-muted">{{ __('Unavailable · No traffic records for this period.') }}</p>
        @else
            <div class="mt-4 flex gap-3 text-xs tabular-nums text-app-copy-muted">
                <div aria-hidden="true" class="flex h-56 flex-col justify-between pt-8 text-end leading-none sm:h-72">
                    @foreach (range(4, 0) as $tick)
                        <span>{{ number_format($tick * $step) }}</span>
                    @endforeach
                </div>
                <div class="min-w-0 flex-1 overflow-x-auto" wire:key="traffic-{{ array_key_first($chartData) }}-{{ array_key_last($chartData) }}">
                    <div class="relative mt-[38px] mb-10 flex h-[180px] sm:h-[244px]" style="min-width: {{ count($points) * 32 }}px">
                        @foreach (range(0, 4) as $tick)
                            <div aria-hidden="true" class="absolute inset-x-0 border-t border-app-outline {{ $tick < 4 ? 'border-dashed' : '' }}" style="top: {{ $tick * 25 }}%"></div>
                        @endforeach
                        <svg aria-hidden="true" viewBox="0 0 100 100" preserveAspectRatio="none" class="pointer-events-none absolute inset-0 size-full overflow-visible text-teal-600 dark:text-teal-400">
                            <defs>
                                <linearGradient id="traffic-fill" x1="0" y1="0" x2="0" y2="1">
                                    <stop stop-color="currentColor" stop-opacity=".16" />
                                    <stop offset="1" stop-color="currentColor" stop-opacity=".01" />
                                </linearGradient>
                            </defs>
                            @foreach ($segments as $line)
                                @continue(count($line) < 2)
                                @php $coordinates = collect($line)->map(fn ($point) => implode(',', $point))->join(' '); @endphp
                                <polygon points="{{ $line[0][0] }},100 {{ $coordinates }} {{ last($line)[0] }},100" fill="url(#traffic-fill)" />
                                <polyline points="{{ $coordinates }}" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round" vector-effect="non-scaling-stroke" />
                            @endforeach
                        </svg>
                        @foreach ($points as $point)
                            @php $description = $point['label'].' · '.($point['count'] === null ? __('Unavailable') : number_format($point['count'])); @endphp
                            <div role="img" tabindex="0" aria-label="{{ $description }}" class="group relative flex flex-1 justify-center focus-visible:outline-offset-[-2px]">
                                <span class="absolute inset-y-0 hidden border-s border-dashed border-app-copy-muted group-hover:block group-focus:block"></span>
                                <span class="pointer-events-none absolute -top-8 z-10 hidden w-max rounded-md bg-accent px-2 py-1 text-accent-foreground group-hover:block group-focus:block {{ $loop->index < $loop->count / 2 ? 'left-0' : 'right-0' }}">{{ $description }}</span>
                                @if ($point['count'] === null)
                                    <span class="absolute bottom-0 w-4 border-b-2 border-dashed border-app-copy-muted"></span>
                                @else
                                    <span style="top: {{ $point['y'] }}%" class="absolute size-2.5 -translate-y-1/2 rounded-full border-2 border-teal-600 bg-app-surface-card group-hover:bg-teal-600 group-focus:bg-teal-600 dark:border-teal-400"></span>
                                @endif
                                @if ($loop->index % $labelInterval === 0)
                                    <span class="absolute top-full mt-4 whitespace-nowrap {{ $loop->index % (2 * $labelInterval) ? 'max-sm:hidden' : '' }} {{ $loop->first ? 'max-sm:left-0' : ($loop->last ? 'max-sm:right-0' : '') }}">{{ $point['date'] }}</span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
            <p class="mt-2 text-xs text-app-copy-muted">{{ __('Traffic counts include HTTP 200 and 404 responses. Historical totals may be partial.') }} @if (in_array(null, $chartData, true)){{ __('Dashed markers indicate unavailable counts.') }}@endif</p>
        @endif
    </section>

    <div class="grid gap-4 @4xl:grid-cols-[minmax(0,1.5fr)_minmax(20rem,1fr)]">
        <section class="app-section">
            <h2 class="font-semibold tracking-tight">{{ __('Most requested endpoints') }}</h2>
            @if ($stats['samples'])
                <table class="mt-4 w-full text-left text-sm tabular-nums">
                    <thead class="text-xs text-app-copy-muted">
                        <tr><th class="pb-2 font-medium">{{ __('Endpoint') }}</th><th class="pb-2 text-end font-medium">{{ __('Responses') }}</th><th class="pb-2 text-end font-medium">{{ __('Share') }}</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($stats['endpoints'] as $endpoint => $hits)
                            <tr class="border-t border-app-outline">
                                <td class="py-3 pe-3 font-mono text-xs wrap-anywhere">{{ $endpoint }}</td>
                                <td class="text-end">{{ number_format($hits) }}</td>
                                <td class="ps-3 text-end text-app-copy-muted">{{ round($hits * 100 / $stats['samples'], 1) }}%</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                <p class="mt-4 text-sm text-app-copy-muted">{{ __('No endpoint samples for these dates.') }}</p>
            @endif
        </section>
        <section class="app-section @container/codes">
            <h2 class="font-semibold tracking-tight">{{ __('HTTP status') }}</h2>
            @if ($stats['samples'])
                @php
                    $offset = 0;
                    $colors = [];
                    foreach ($stats['codes'] as $code => $hits) {
                        $colors[$code] = match (true) {
                            $code >= 500 => 'text-rose-500',
                            $code === 429 => 'text-violet-500',
                            $code === 404 => 'text-amber-500',
                            $code >= 400 => 'text-orange-600',
                            $code >= 300 => 'text-sky-500',
                            default => 'text-teal-600',
                        };
                    }
                @endphp
                <div class="mt-6 flex flex-wrap items-center justify-center gap-6">
                    <div class="relative grid size-36 place-items-center">
                        <svg class="absolute size-full -rotate-90" aria-hidden="true" viewBox="0 0 100 100" fill="none" stroke="currentColor" stroke-width="12">
                            @foreach ($stats['codes'] as $code => $hits)
                                <circle cx="50" cy="50" r="43" pathLength="{{ $stats['samples'] }}" stroke-dasharray="{{ $hits }} {{ $stats['samples'] }}" stroke-dashoffset="-{{ $offset }}" class="{{ $colors[$code] }}" />
                                @php $offset += $hits; @endphp
                            @endforeach
                        </svg>
                        <div class="text-center"><p class="font-semibold tabular-nums">{{ number_format($stats['samples']) }}</p><p class="text-xs text-app-copy-muted">{{ __('Responses') }}</p></div>
                    </div>
                    <dl class="min-w-36 flex-1 space-y-3 text-sm tabular-nums">
                        @foreach ($stats['codes'] as $code => $hits)
                            <div class="flex items-center gap-2">
                                <dt class="flex items-center gap-2"><span class="size-2 rounded-full bg-current {{ $colors[$code] }}"></span>{{ $code }}</dt>
                                <dd class="ms-auto">{{ number_format($hits) }} <span class="ms-2 inline-block w-14 text-end text-app-copy-muted">{{ round($hits * 100 / $stats['samples'], 1) }}%</span></dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
            @else
                <p class="mt-4 text-sm text-app-copy-muted">{{ __('No HTTP status samples for these dates.') }}</p>
            @endif
        </section>
    </div>
    <p class="text-xs leading-relaxed text-app-copy-muted">
        @if ($stats['samples'])
            {{ __('Response samples: :first to :last.', ['first' => $stats['first'], 'last' => $stats['last']]) }}
        @endif
        {{ __('Endpoint, status and timing data cover measured responses only. Error rate includes 4xx and 5xx responses. Earlier traffic totals have no performance details.') }}
    </p>
</div>
