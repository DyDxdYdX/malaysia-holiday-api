<x-layouts::app :title="__('Dashboard')">
    @php
        $published = $statuses->get('published', 0);
        $colors = ['published' => 'text-teal-600', 'confirmed' => 'text-sky-500', 'draft' => 'text-amber-500', 'overridden' => 'text-violet-400', 'cancelled' => 'text-zinc-400'];
        $breakdown = array_replace(array_fill_keys(array_keys($colors), 0), $statuses->all());
    @endphp
    <div class="@container space-y-4">
        <div class="admin-header">
            <h1 class="app-page-title">{{ __('Overview') }}</h1>
            <div class="flex flex-wrap gap-2">
                <flux:button :href="route('admin.batches.index')" variant="ghost" wire:navigate>{{ __('Review batches') }}</flux:button>
                <flux:button :href="route('admin.holidays.create')" icon="plus" x-data x-on:click.prevent="$dispatch('manual-holiday')" aria-haspopup="dialog">{{ __('Add holiday') }}</flux:button>
                <flux:button :href="route('admin.sources.create')" variant="primary" icon="arrow-up-tray" wire:navigate>{{ __('Upload source') }}</flux:button>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-3 @3xl:grid-cols-5">
            @foreach ([
                [__('Holiday records'), $holidayCount, 'admin.holidays.index', 'clipboard-document-list', 'text-accent'],
                [__('Published'), $published, 'admin.holidays.index', 'check-circle', 'text-teal-700 dark:text-teal-300'],
                [__('Pending batches'), $pendingBatchCount, 'admin.batches.index', 'clock', 'text-brand-gold'],
                [__('Sources'), $sourceCount, 'admin.sources.index', 'document-duplicate', 'text-sky-700 dark:text-sky-300'],
                [__('Overrides'), $overrideCount, 'admin.overrides.index', 'adjustments-horizontal', 'text-violet-700 dark:text-violet-300'],
            ] as [$label, $count, $route, $icon, $tone])
                <a href="{{ route($route) }}" wire:navigate class="group rounded-xl border border-app-outline bg-app-surface-card p-3 transition hover:border-accent/60 hover:shadow-sm @max-3xl:first:col-span-2 @4xl:px-5 @4xl:py-4">
                    <span class="flex items-center gap-2 text-sm font-medium text-app-copy-muted group-hover:text-app-copy">
                        <span class="rounded-lg bg-current/10 p-1.5 {{ $tone }}"><flux:icon :name="$icon" class="size-4" /></span>{{ $label }}
                    </span>
                    <span @class(['mt-1 block text-2xl font-semibold tracking-tight tabular-nums', 'text-amber-700 dark:text-amber-400' => $route === 'admin.batches.index' && $count])>{{ number_format($count) }}</span>
                </a>
            @endforeach
        </div>

        <div class="grid gap-4 @4xl:grid-cols-[minmax(0,1fr)_minmax(20rem,36%)] @6xl:grid-cols-[minmax(0,1fr)_minmax(26rem,34%)] [&>section]:bg-app-surface-card">
            <section class="min-w-0 rounded-lg border border-app-outline p-4 @4xl:p-5">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="font-semibold tracking-tight"><a href="{{ route('admin.analytics') }}" wire:navigate class="hover:underline">{{ __('API traffic') }}</a></h2>
                    <nav aria-label="{{ __('Traffic period') }}" class="flex rounded-md bg-app-surface-low p-0.5 text-xs font-medium">
                        @foreach ([7, 30] as $days)
                            <a href="{{ route('dashboard', ['period' => $days]) }}" wire:navigate @if ($days === $period) aria-current="page" @endif class="rounded-sm px-3 py-1.5 text-app-copy-muted hover:text-app-copy aria-[current=page]:bg-app-surface-card aria-[current=page]:text-app-copy aria-[current=page]:shadow-xs">{{ __(':days days', ['days' => $days]) }}</a>
                        @endforeach
                    </nav>
                </div>
                @if ($traffic['apiRequests'] === null)
                    <div class="mt-4 grid min-h-44 place-content-center rounded-md bg-app-surface-low/50 px-4 text-center text-sm">
                        <p class="font-medium">{{ __('No API counts available for these dates.') }}</p>
                        <a href="{{ route('admin.analytics') }}" wire:navigate class="mt-1 text-app-copy-muted underline underline-offset-4">{{ __('Explore other dates in Analytics') }}</a>
                    </div>
                @else
                    @php($peak = max($traffic['chartData']))
                    <p class="mt-2 text-sm text-app-copy-muted"><span class="me-1 text-2xl font-semibold tracking-tight text-app-copy tabular-nums">{{ number_format($traffic['apiRequests']) }}</span>{{ __('recorded requests') }}</p>
                    <div class="relative mt-5 flex h-36 border-y border-dashed border-app-outline before:absolute before:inset-x-0 before:top-1/2 before:border-t before:border-dashed before:border-app-outline">
                        @foreach ($traffic['chartData'] as $date => $count)
                            @php($description = \Illuminate\Support\Carbon::parse($date)->format('j M').' · '.($count === null ? __('Unavailable') : number_format($count)))
                            <div tabindex="0" role="img" aria-label="{{ $description }}" class="group relative flex min-w-0 flex-1 items-end justify-center hover:bg-app-surface-low/50 focus-visible:bg-app-surface-low">
                                <span class="pointer-events-none absolute bottom-full z-10 mb-1 hidden w-max rounded bg-accent px-2 py-1 text-xs text-accent-foreground group-hover:block group-focus:block {{ $loop->index < $period / 2 ? 'left-0' : 'right-0' }}">{{ $description }}</span>
                                @if ($count === null)
                                    <span class="w-2/3 max-w-10 border-t border-dashed border-app-copy-muted"></span>
                                @else
                                    <span class="min-h-px w-2/3 max-w-10 rounded-t-sm bg-linear-to-t from-accent to-red-400" style="height: {{ $count * 100 / $peak }}%"></span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                    <div class="mt-2 flex justify-between gap-2 text-xs text-app-copy-muted">
                        <span>{{ \Illuminate\Support\Carbon::parse(array_key_first($traffic['chartData']))->format('j M') }}</span>
                        <span>{{ __('Dashed: unavailable · UTC') }}</span>
                        <span>{{ \Illuminate\Support\Carbon::parse(array_key_last($traffic['chartData']))->format('j M') }}</span>
                    </div>
                @endif
            </section>

            <section class="@container/status flex min-w-0 flex-col rounded-lg border border-app-outline p-4 @4xl:p-5">
                <h2 class="font-semibold tracking-tight">{{ __('Publication status') }}</h2>
                <div class="mt-4 flex flex-1 flex-col items-center justify-center gap-5 @sm/status:flex-row @sm/status:gap-6">
                    <svg aria-hidden="true" viewBox="0 0 100 100" class="aspect-square w-32 shrink-0 -rotate-90 @sm/status:w-[40%] @sm/status:max-w-48" fill="none" stroke="currentColor" stroke-width="50">
                        @if ($holidayCount)
                            @php($offset = 0)
                            @foreach ($breakdown as $status => $count)
                                @continue(! $count)
                                <circle cx="50" cy="50" r="25" pathLength="{{ $holidayCount }}" stroke-dasharray="{{ $count }} {{ $holidayCount }}" stroke-dashoffset="-{{ $offset }}" class="{{ $colors[$status] ?? 'text-zinc-500' }}" />
                                @php($offset += $count)
                            @endforeach
                        @else
                            <circle cx="50" cy="50" r="25" class="text-app-surface-low" />
                        @endif
                    </svg>
                    <dl class="w-full space-y-2.5 text-sm @sm/status:flex-1">
                        @foreach ($breakdown as $status => $count)
                            <div class="flex items-center justify-between gap-2">
                                <dt class="flex items-center gap-2"><span class="size-2 rounded-full bg-current {{ $colors[$status] ?? 'text-zinc-500' }}"></span>{{ str($status)->replace('_', ' ')->ucfirst() }}</dt>
                                <dd class="flex gap-2 text-right tabular-nums"><span class="font-medium">{{ number_format($count) }}</span><span class="w-10 text-app-copy-muted">{{ $holidayCount ? round(100 * $count / $holidayCount).'%' : '—' }}</span></dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
            </section>

            <section class="min-w-0 rounded-lg border border-app-outline p-4 @4xl:p-5">
                <div class="mb-4 flex items-center justify-between gap-3">
                    <h2 class="font-semibold tracking-tight">{{ __('Recent imports') }}</h2>
                    <a href="{{ route('admin.batches.index') }}" wire:navigate class="text-sm text-app-copy-muted hover:underline">{{ __('All batches') }}</a>
                </div>
                @if ($recentBatches->isEmpty())
                    <p class="py-3 text-sm text-app-copy-muted">{{ __('No imports yet.') }} <a href="{{ route($sourceCount ? 'admin.sources.index' : 'admin.sources.create') }}" wire:navigate class="text-app-copy underline underline-offset-4">{{ $sourceCount ? __('Choose a source') : __('Upload your first source') }}</a></p>
                @else
                    <div class="overflow-x-auto">
                        <table class="app-table app-table-compact">
                            <thead><tr><th>{{ __('Batch') }}</th><th>{{ __('Source') }}</th><th>{{ __('Status') }}</th><th>{{ __('Valid rows') }}</th></tr></thead>
                            <tbody>
                                @foreach ($recentBatches as $batch)
                                    <tr class="relative">
                                        <td><a href="{{ route('admin.batches.show', $batch) }}" wire:navigate class="font-medium after:absolute after:inset-0">#{{ $batch->id }}</a></td>
                                        <td class="max-w-64 break-words">{{ $batch->source?->source_name ?? __('Unknown source') }} <span class="text-app-copy-muted">· {{ $batch->year }}</span></td>
                                        <td><span @class(['text-xs font-medium', match ($batch->status) { 'published' => 'text-teal-700 dark:text-teal-300', 'failed', 'rejected' => 'text-red-700 dark:text-red-300', default => 'text-amber-800 dark:text-amber-300' }])>{{ str($batch->status)->replace('_', ' ')->ucfirst() }}</span></td>
                                        <td class="text-xs tabular-nums">
                                            {{ number_format($batch->valid_rows) }}/{{ number_format($batch->total_rows) }}
                                            @if ($batch->total_rows)
                                                <progress aria-label="{{ __('Valid rows') }}" value="{{ $batch->valid_rows }}" max="{{ $batch->total_rows }}" class="mt-1 block h-1 w-20 appearance-none overflow-hidden rounded-sm bg-app-surface-low [&::-webkit-progress-bar]:bg-app-surface-low [&::-webkit-progress-value]:bg-teal-600 [&::-moz-progress-bar]:bg-teal-600"></progress>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            <section class="min-w-0 rounded-lg border border-app-outline p-4 @4xl:p-5">
                <div class="mb-4 flex items-center justify-between gap-3">
                    <h2 class="font-semibold tracking-tight">{{ __('Recent activity') }}</h2>
                    <a href="{{ route('admin.audit-logs.index') }}" wire:navigate class="text-sm text-app-copy-muted hover:underline">{{ __('Audit logs') }}</a>
                </div>
                <ol class="divide-y divide-app-outline">
                    @forelse ($recentActivity as $event)
                        <li class="py-3 text-sm">
                            <p class="font-medium break-words">{{ str($event->action)->replace(['_', '.'], ' ')->ucfirst() }} @if ($event->entity_id)<span class="text-app-copy-muted">#{{ $event->entity_id }}</span>@endif</p>
                            <div class="mt-1 flex justify-between gap-2 text-xs text-app-copy-muted">
                                <span class="truncate">{{ $event->actor?->name ?? __('System') }}</span>
                                <time class="shrink-0" datetime="{{ $event->created_at->toIso8601String() }}">{{ $event->created_at->diffForHumans() }}</time>
                            </div>
                        </li>
                    @empty
                        <li class="py-3 text-sm text-app-copy-muted">{{ __('No activity recorded yet.') }}</li>
                    @endforelse
                </ol>
            </section>
        </div>
    </div>
    <x-holiday-dialog />
</x-layouts::app>
