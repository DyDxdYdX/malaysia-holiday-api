<x-layouts::app :title="__('School Holidays')">
    <div class="admin-page">
        <div class="admin-header">
            <div>
                <p class="app-label text-brand-red">{{ __('KPM Academic Calendar') }}</p>
                <h1 class="app-page-title mt-2">{{ __('School Holidays') }}</h1>
                <p class="app-page-copy mt-2">{{ __('Manage term breaks and extra festival days. Only published records appear in the API and public calendar.') }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                @if ($draftCount > 0)
                    <form method="POST" action="{{ route('admin.school-holidays.publish') }}">
                        @csrf
                        <input type="hidden" name="year" value="{{ $filters['year'] }}" />
                        <flux:button type="submit" variant="ghost" icon="check">{{ __('Publish all :count drafts for :year', ['count' => $draftCount, 'year' => $filters['year']]) }}</flux:button>
                    </form>
                @endif
                <livewire:admin.kpm-calendar-import :year="(int) $filters['year']" />
                <flux:button :href="route('admin.school-holidays.create')" variant="primary" icon="plus" wire:navigate>{{ __('Add School Holiday') }}</flux:button>
            </div>
        </div>

        @if (session('status'))
            <div class="app-card p-4" role="status">{{ session('status') }}</div>
        @endif

        <section class="app-section space-y-4">
            <form method="GET" action="{{ route('admin.school-holidays.index') }}" class="grid gap-3 md:grid-cols-4">
                <flux:input name="year" type="number" min="2000" max="2100" :label="__('Academic year')" :value="$filters['year']" />
                <flux:select name="state_code" :label="__('State')">
                    <flux:select.option value="">{{ __('All states') }}</flux:select.option>
                    @foreach ($stateOptions as $stateCode => $stateName)
                        <flux:select.option value="{{ $stateCode }}" :selected="$filters['state_code'] === $stateCode">
                            {{ $stateCode }} · {{ $stateName }}
                        </flux:select.option>
                    @endforeach
                </flux:select>
                <flux:select name="status" :label="__('Status')">
                    <flux:select.option value="">{{ __('All') }}</flux:select.option>
                    @foreach (\App\Models\SchoolHoliday::STATUSES as $status)
                        <flux:select.option value="{{ $status }}" :selected="$filters['status'] === $status">{{ ucfirst($status) }}</flux:select.option>
                    @endforeach
                </flux:select>
                <div class="flex flex-wrap items-end gap-2">
                    <flux:button type="submit" variant="primary" icon="funnel">{{ __('Filter') }}</flux:button>
                    <flux:button :href="route('admin.school-holidays.index')" variant="ghost" icon="x-mark" wire:navigate>{{ __('Reset') }}</flux:button>
                </div>
            </form>
        </section>

        <div class="app-card overflow-x-auto">
            <table class="app-table">
                <thead>
                    <tr>
                        <th>{{ __('Start') }}</th>
                        <th>{{ __('End') }}</th>
                        <th>{{ __('Days') }}</th>
                        <th>{{ __('Name') }}</th>
                        <th>{{ __('Group') }}</th>
                        <th>{{ __('States') }}</th>
                        <th>{{ __('Type') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th>{{ __('Manage') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($schoolHolidays as $schoolHoliday)
                        <tr>
                            <td class="font-mono whitespace-nowrap">{{ $schoolHoliday->start_date->toDateString() }}</td>
                            <td class="font-mono whitespace-nowrap">{{ $schoolHoliday->end_date->toDateString() }}</td>
                            <td>{{ $schoolHoliday->durationDays() }}</td>
                            <td>{{ $schoolHoliday->name }}</td>
                            <td><span class="app-badge app-badge-navy">{{ $schoolHoliday->school_group }}</span></td>
                            <td>{{ $schoolHoliday->state_codes === $schoolGroups[$schoolHoliday->school_group] ? __('Whole group') : implode(', ', $schoolHoliday->state_codes) }}</td>
                            <td>{{ $schoolHoliday->type === 'festival' ? __('Festival') : __('Term break') }}</td>
                            <td><span @class(['app-badge', 'app-badge-gold' => $schoolHoliday->status === 'draft'])>{{ $schoolHoliday->status }}</span></td>
                            <td class="whitespace-nowrap">
                                <div class="flex items-center gap-3">
                                    <a class="admin-action-link" href="{{ route('admin.school-holidays.edit', $schoolHoliday) }}" wire:navigate>{{ __('Edit') }}</a>
                                    <form method="POST" action="{{ route('admin.school-holidays.destroy', $schoolHoliday) }}" onsubmit="return confirm(@js(__('Delete this school holiday?')))">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="admin-action-link text-brand-red">{{ __('Delete') }}</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9">{{ __('No school holidays match the current filters.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $schoolHolidays->links() }}
    </div>
</x-layouts::app>
