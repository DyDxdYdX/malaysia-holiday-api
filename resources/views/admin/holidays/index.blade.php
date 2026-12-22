<x-layouts::app :title="__('Holiday Management')">
    <div class="admin-page">
        <div class="admin-header">
            <div>
                <h1 class="app-page-title">{{ __('Holiday Management') }}</h1>
                <p class="app-page-copy mt-1">{{ __('Search and filter holiday records, then create overrides when corrections are needed.') }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <flux:button :href="route('admin.holidays.calendar')" variant="ghost" icon="calendar" wire:navigate>{{ __('Calendar View') }}</flux:button>
                <flux:button :href="route('admin.holidays.create')" variant="primary" icon="plus" wire:navigate>{{ __('Add Manual Holiday') }}</flux:button>
            </div>
        </div>

        <section class="min-w-0">
            <form method="GET" action="{{ route('admin.holidays.index') }}" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-[repeat(4,minmax(0,1fr))_auto]">
                <flux:input name="q" :label="__('Search')" :value="$filters['q']" :placeholder="__('Name, state, date, note...')" />
                <flux:input name="year" type="number" min="2000" max="2100" :label="__('Year')" :value="$filters['year']" />
                <flux:select name="state_code" :label="__('State')">
                    <flux:select.option value="">{{ __('All states') }}</flux:select.option>
                    @foreach ($stateOptions as $stateCode => $stateName)
                        <flux:select.option value="{{ $stateCode }}" :selected="$filters['state_code'] === $stateCode">
                            {{ $stateCode }} · {{ $stateName }}
                        </flux:select.option>
                    @endforeach
                </flux:select>
                <flux:select name="scope" :label="__('Scope')">
                    <flux:select.option value="">{{ __('All') }}</flux:select.option>
                    @foreach (['federal', 'state', 'custom'] as $scopeOption)
                        <flux:select.option value="{{ $scopeOption }}" :selected="$filters['scope'] === $scopeOption">{{ ucfirst($scopeOption) }}</flux:select.option>
                    @endforeach
                </flux:select>
                <div class="flex items-end gap-2">
                    <flux:button type="submit" variant="primary" icon="funnel">{{ __('Filter') }}</flux:button>
                    <flux:button :href="route('admin.holidays.index')" variant="ghost" icon="x-mark" wire:navigate>{{ __('Reset') }}</flux:button>
                </div>
            </form>
        </section>

        <div class="app-card overflow-x-auto">
            <table class="app-table">
                <thead>
                    <tr>
                        <th scope="col">{{ __('Holiday date') }}</th>
                        <th scope="col">{{ __('Holiday') }}</th>
                        <th scope="col">{{ __('Coverage') }}</th>
                        <th scope="col">{{ __('Status') }}</th>
                        <th scope="col" class="whitespace-nowrap">{{ __('Last updated (MYT)') }}</th>
                        <th scope="col" class="text-end">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($holidays as $holiday)
                        @php
                            $codes = $holiday->stateCodes();
                            $updated = $holiday->updated_at?->copy()->timezone('Asia/Kuala_Lumpur');
                        @endphp
                        <tr>
                            <td class="whitespace-nowrap">
                                <time datetime="{{ $holiday->date->toDateString() }}" class="font-medium tabular-nums">{{ $holiday->date->format('j M Y') }}</time>
                                <span class="mt-0.5 block text-xs text-app-copy-muted">{{ $holiday->date->format('l') }}</span>
                            </td>
                            <td class="min-w-48 max-w-sm">
                                <p class="font-medium wrap-anywhere">{{ $holiday->name }}</p>
                                <p class="mt-0.5 text-xs text-app-copy-muted">
                                    {{ str($holiday->scope)->replace('_', ' ')->ucfirst() }}
                                    @if ($holiday->type !== $holiday->scope)
                                        · {{ str($holiday->type)->replace('_', ' ')->ucfirst() }}
                                    @endif
                                </p>
                            </td>
                            <td class="min-w-36 max-w-60">
                                @if (\App\Support\MalaysiaStates::isAll($codes))
                                    {{ __('All states') }}
                                @elseif (count($codes) > 2)
                                    <details>
                                        <summary class="cursor-pointer">{{ __(':count states', ['count' => count($codes)]) }}</summary>
                                        <p class="mt-1 text-xs leading-relaxed text-app-copy-muted">{{ implode(', ', $codes) }}</p>
                                    </details>
                                @else
                                    {{ collect($codes)->map(fn ($code) => $stateOptions[$code] ?? $code)->join(', ') ?: '—' }}
                                @endif
                            </td>
                            <td class="whitespace-nowrap">
                                <span class="inline-flex items-center gap-2">
                                    <span @class(['size-2 rounded-full', match ($holiday->status) {
                                        'published' => 'bg-teal-600',
                                        'confirmed' => 'bg-sky-500',
                                        'overridden' => 'bg-violet-500',
                                        'cancelled' => 'bg-rose-500',
                                        default => 'bg-zinc-400',
                                    }])></span>
                                    {{ ucfirst($holiday->status) }}
                                </span>
                                @if ($holiday->is_subject_to_change)
                                    <p class="mt-0.5 text-xs text-amber-700 dark:text-amber-400">{{ __('Subject to change') }}</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap tabular-nums">
                                @if ($updated)
                                    <time datetime="{{ $updated->toIso8601String() }}">
                                        {{ $updated->format('j M Y') }}
                                        <span class="mt-0.5 block text-xs text-app-copy-muted">{{ $updated->format('g:i A') }}</span>
                                    </time>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="text-end whitespace-nowrap">
                                <a class="admin-action-link inline-flex items-center gap-1.5" href="{{ route('admin.overrides.create', ['holiday_id' => $holiday->id]) }}" aria-label="{{ __('Create override for :name', ['name' => $holiday->name]) }}">
                                    {{ __('Create override') }} <flux:icon.arrow-up-right class="size-3.5 text-app-copy-muted" />
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">{{ __('No holidays match the current filters.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $holidays->links() }}
    </div>
</x-layouts::app>
