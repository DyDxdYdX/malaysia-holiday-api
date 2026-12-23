<div class="min-w-0 space-y-4">
    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4 xl:has-[button[data-reset]]:grid-cols-[repeat(4,minmax(0,1fr))_auto]">
        <flux:input wire:model.live.debounce.350ms="search" :label="__('Search')" :placeholder="__('Name, state, date, note...')" />
        <flux:input wire:model.live.debounce.350ms="year" type="number" min="2000" max="2100" :label="__('Year')" :placeholder="__('Enter year')" />
        <flux:select wire:model.live="stateCode" :label="__('State')">
            <flux:select.option value="">{{ __('All states') }}</flux:select.option>
            @foreach ($stateOptions as $code => $stateName)
                <flux:select.option value="{{ $code }}">
                    {{ $code }} · {{ $stateName }}
                </flux:select.option>
            @endforeach
        </flux:select>
        <flux:select wire:model.live="scope" :label="__('Scope')">
            <flux:select.option value="">{{ __('All') }}</flux:select.option>
            @foreach (['federal', 'state', 'custom'] as $scopeOption)
                <flux:select.option value="{{ $scopeOption }}">{{ ucfirst($scopeOption) }}</flux:select.option>
            @endforeach
        </flux:select>
        @if ($this->hasFilters())
            <flux:button data-reset wire:click="clearFilters" variant="ghost" icon="x-mark" class="self-end">{{ __('Reset') }}</flux:button>
        @endif
    </div>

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
                    @endphp
                    <tr wire:key="holiday-{{ $holiday->id }}">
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
                            <x-admin.status :value="$holiday->status" />
                            @if ($holiday->is_subject_to_change)
                                <p class="mt-1 flex items-center gap-1 text-xs text-amber-700 dark:text-amber-400">
                                    <flux:icon.exclamation-triangle variant="micro" class="size-3.5" />{{ __('Subject to change') }}
                                </p>
                            @endif
                        </td>
                        <td class="whitespace-nowrap tabular-nums">
                            <x-admin.timestamp :value="$holiday->updated_at" />
                        </td>
                        <td class="text-end whitespace-nowrap">
                            @if ($holiday->status === 'published')
                                <flux:button size="sm" icon="pencil"
                                    :href="route('admin.overrides.create', ['holiday_id' => $holiday->id])"
                                    :aria-label="__('Create override for :name', ['name' => $holiday->name])" aria-haspopup="dialog"
                                    :data-holiday="json_encode(['id' => $holiday->id, 'name' => $holiday->name, 'date' => $holiday->date->toDateString(), 'state' => $codes[0] ?? '', 'states' => $codes])"
                                    x-on:click.prevent="$dispatch('create-override', { holiday: JSON.parse($el.dataset.holiday) })">
                                    {{ __('Create override') }}
                                </flux:button>
                            @else
                                <span class="text-app-copy-muted" title="{{ __('Only published holidays can be overridden.') }}">—</span>
                            @endif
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
