@php
    $start = \Illuminate\Support\Carbon::create($filters['year'], $month['month_number'], 1);
    $today = now('Asia/Kuala_Lumpur');
    $monthUrl = fn ($date) => route('admin.holidays.calendar', [...$filters, 'year' => $date->year, 'month' => $date->month]);
    $states = \App\Support\MalaysiaStates::options();
    $colors = [
        'Federal' => 'border-teal-600 bg-teal-500/10 text-teal-900 dark:text-teal-200',
        'State' => 'border-sky-600 bg-sky-500/10 text-sky-900 dark:text-sky-200',
        'School' => 'border-violet-500 bg-violet-500/10 text-violet-900 dark:text-violet-200',
        'Other' => 'border-amber-500 bg-amber-500/10 text-amber-900 dark:text-amber-200',
    ];
    $hasEvents = false;
@endphp

<div class="admin-page min-w-0 @container">
    <header class="admin-header">
        <div>
            <h1 class="app-page-title">{{ $title }}</h1>
            <p class="app-page-copy mt-1">{{ __('Review public and school holidays across Malaysia.') }}</p>
        </div>
    </header>

    <form method="GET" action="{{ $formAction }}" x-data
        x-on:submit.prevent="Livewire.navigate($el.action + '?' + new URLSearchParams(new FormData($el)))"
        class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 lg:has-[a[data-reset]]:grid-cols-[repeat(3,minmax(0,1fr))_auto]">
        <input type="hidden" name="month" value="{{ $filters['month'] }}" />
        <flux:input name="year" type="number" min="2000" max="2100" :value="$filters['year']" :label="__('Year')" :placeholder="__('Enter year')"
            x-on:input.debounce.350ms="if ($el.isConnected && $el.validity.valid) $el.form.requestSubmit()" />
        <flux:select name="state_code" :label="__('State')" x-on:change="$el.form.requestSubmit()">
            <option value="">{{ __('All states') }}</option>
            @foreach ($states as $code => $name)
                <option value="{{ $code }}" @selected($filters['state_code'] === $code)>{{ $code }} · {{ $name }}</option>
            @endforeach
        </flux:select>
        <flux:select name="scope" :label="__('Scope')" x-on:change="$el.form.requestSubmit()">
            <option value="">{{ __('All') }}</option>
            @foreach (['federal', 'state', 'federal_and_state', 'custom'] as $scope)
                <option value="{{ $scope }}" @selected($filters['scope'] === $scope)>{{ str($scope)->replace('_', ' ')->ucfirst() }}</option>
            @endforeach
        </flux:select>
        @if ((int) $filters['year'] !== now()->year || $filters['state_code'] !== '' || $filters['scope'] !== '')
            <flux:button data-reset :href="route('admin.holidays.calendar', ['month' => $filters['month']])" variant="ghost" icon="x-mark" class="self-end" wire:navigate>{{ __('Reset') }}</flux:button>
        @endif
        <noscript><button type="submit">{{ __('Filter') }}</button></noscript>
    </form>

    <section class="app-card overflow-hidden" aria-labelledby="month-title">
        <header class="flex flex-wrap items-center justify-between gap-4 p-4">
            <div class="flex flex-wrap items-center gap-3">
                <h2 id="month-title" class="text-lg font-semibold tracking-tight">{{ $start->format('F Y') }}</h2>
                <flux:button.group>
                    <flux:button size="sm" icon="chevron-left" :aria-label="__('Previous month')" :href="$monthUrl($start->copy()->subMonth())" wire:navigate />
                    <flux:button size="sm" :href="$monthUrl($today)" wire:navigate>{{ __('Today') }}</flux:button>
                    <flux:button size="sm" icon="chevron-right" :aria-label="__('Next month')" :href="$monthUrl($start->copy()->addMonth())" wire:navigate />
                </flux:button.group>
            </div>
            <div class="flex flex-wrap gap-4 text-xs font-medium text-app-copy-muted">
                @foreach ($colors as $label => $color)
                    <span class="flex items-center gap-1.5"><span class="size-2 rounded-full border-4 {{ $color }}"></span>{{ __($label) }}</span>
                @endforeach
            </div>
        </header>
        <nav aria-label="{{ __('Select month') }}" class="mx-4 mb-4 grid grid-cols-6 gap-1 rounded-xl bg-app-surface-low p-1 @2xl:grid-cols-12">
            @foreach (range(1, 12) as $number)
                @php
                    $date = $start->copy()->month($number);
                @endphp
                <a href="{{ $monthUrl($date) }}" wire:navigate @if ($number === $start->month) aria-current="date" @endif
                    class="rounded-lg py-2 text-center text-xs font-medium transition hover:bg-app-surface-card aria-[current=date]:bg-teal-700 aria-[current=date]:text-white aria-[current=date]:shadow-sm">{{ $date->format('M') }}</a>
            @endforeach
        </nav>
        <div class="hidden grid-cols-7 border-t border-app-outline py-2 text-center text-xs font-medium text-app-copy-muted @4xl:grid">
            @foreach (['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $weekday)
                <div>{{ __($weekday) }}</div>
            @endforeach
        </div>
        <div class="grid gap-px border-t border-app-outline bg-app-outline @4xl:grid-cols-7">
            @foreach ($month['weeks'] as $week)
                @foreach ($week as $day)
                    @php
                        $date = $day['date'];
                        $isToday = $date->toDateString() === $today->toDateString();
                        $events = $day['in_month'] ? $day['holidays']->toBase()->concat($schoolHolidays->filter(fn ($school) => $school->includesDate($date))) : collect();
                        $hasEvents = $hasEvents || $events->isNotEmpty();
                    @endphp
                    <div @class(['min-w-0 space-y-1.5 bg-app-surface-card p-2 @4xl:min-h-24 @6xl:min-h-28', 'hidden @4xl:block' => $events->isEmpty(), 'bg-app-surface-low! text-app-copy-muted' => ! $day['in_month']])>
                        <time datetime="{{ $date->toDateString() }}" class="flex items-center gap-1.5 text-xs font-medium">
                            <span @class(['grid size-6 place-items-center rounded-full tabular-nums', 'bg-teal-700 text-white' => $isToday])>{{ $date->day }}</span>
                            <span class="@4xl:hidden">{{ $date->format('M · l') }}</span>
                            @if ($isToday)<span class="text-teal-700 dark:text-teal-300">{{ __('Today') }}</span>@endif
                        </time>
                        @foreach ($events as $event)
                            @php
                                $school = $event instanceof \App\Models\SchoolHoliday;
                                $category = $school ? 'School' : match ($event->scope) {
                                    'state' => 'State', 'federal' => 'Federal', default => 'Other',
                                };
                                $codes = $school ? [] : $event->stateCodes();
                                $coverage = $school ? __('Group :group', ['group' => $event->school_group]) : (count($codes) === count($states) ? __('All States') : implode(', ', $codes));
                            @endphp
                            <a href="{{ route($school ? 'admin.school-holidays.edit' : 'admin.holidays.edit', $event) }}" wire:navigate
                                aria-label="{{ __('Edit :name', ['name' => $event->name]) }}" class="block space-y-1 rounded-r-sm border-s-[3px] p-2 text-xs wrap-anywhere transition hover:shadow-sm hover:ring-1 hover:ring-current {{ $colors[$category] }}">
                                <span class="flex items-start justify-between gap-1 font-semibold">
                                    <span @class(['line-through' => $event->status === 'cancelled'])>{{ $event->name }}</span>
                                    <flux:icon.pencil class="size-3.5 shrink-0" />
                                </span>
                                <span class="block">{{ $school ? __('School') : str($event->scope)->replace('_', ' ')->ucfirst() }}@if ($coverage) · {{ $coverage }}@endif</span>
                                <span class="inline-block rounded bg-app-surface-card/70 px-1.5 py-0.5 text-[11px] font-medium">{{ ucfirst($event->status) }}</span>
                            </a>
                        @endforeach
                    </div>
                @endforeach
            @endforeach
        </div>
        @unless ($hasEvents)
            <p class="p-5 text-center text-sm text-app-copy-muted">{{ __('No holidays match this month and filters.') }}</p>
        @endunless
    </section>
</div>
</div>
