<x-admin.directory :title="__('School Holidays')" :description="__('Manage term breaks and festival days for the :year academic year.', ['year' => $academicYear])"
    :records="$schoolHolidays" :columns="['Holiday period', 'Holiday', 'Coverage', 'Status', 'Last updated (MYT)', 'Actions']" :placeholder="__('Holiday name')">
    <x-slot:actions>
        @if ($draftCount)
            <flux:modal.trigger name="publish-drafts">
                <flux:button variant="ghost" icon="check">{{ __('Publish all :count drafts for :year', ['count' => $draftCount, 'year' => $academicYear]) }}</flux:button>
            </flux:modal.trigger>
        @endif
        <livewire:admin.kpm-calendar-import :year="$academicYear" :key="'import-'.$academicYear" />
        <flux:modal.trigger name="add-school">
            <flux:button variant="primary" icon="plus">{{ __('Add School Holiday') }}</flux:button>
        </flux:modal.trigger>
    </x-slot:actions>
    <x-slot:filters>
        <div class="flex-[1_1_9rem]"><flux:input wire:model.live.debounce.350ms="year" type="number" min="2000" max="2100" :label="__('Academic year')" :placeholder="(string) now()->year" /></div>
        <div class="flex-[1_1_10rem]">
            <flux:select wire:model.live="stateCode" :label="__('State')">
                <option value="">{{ __('All states') }}</option>
                @foreach ($stateOptions as $code => $name)<option value="{{ $code }}">{{ $code }} · {{ $name }}</option>@endforeach
            </flux:select>
        </div>
        <div class="flex-[1_1_8rem]">
            <flux:select wire:model.live="group" :label="__('Group')">
                <option value="">{{ __('All groups') }}</option>
                @foreach ($schoolGroups as $key => $codes)<option value="{{ $key }}">{{ __('Group :key', ['key' => $key]) }}</option>@endforeach
            </flux:select>
        </div>
        <div class="flex-[1_1_9rem]">
            <flux:select wire:model.live="status" :label="__('Status')">
                <option value="">{{ __('All statuses') }}</option>
                @foreach (\App\Models\SchoolHoliday::STATUSES as $value)<option value="{{ $value }}">{{ ucfirst($value) }}</option>@endforeach
            </flux:select>
        </div>
    </x-slot:filters>
    @foreach ($schoolHolidays as $record)
        <tr wire:key="school-{{ $record->id }}">
            <td class="whitespace-nowrap tabular-nums">
                <span class="font-medium">
                    @if (! $record->start_date->isSameDay($record->end_date))
                        {{ $record->start_date->format($record->start_date->isSameMonth($record->end_date) ? 'j' : ($record->start_date->isSameYear($record->end_date) ? 'j M' : 'j M Y')) }} –
                    @endif
                    {{ $record->end_date->format('j M Y') }}
                </span>
                <p class="app-label mt-0.5">{{ trans_choice(':count day|:count days', $record->durationDays()) }}</p>
            </td>
            <td class="min-w-44"><p class="font-medium">{{ $record->name }}</p><p class="app-label mt-0.5">{{ $record->type === 'festival' ? __('Festival') : __('Term break') }}</p></td>
            <td class="min-w-36 max-w-56">
                {{ __('Group :group', ['group' => $record->school_group]) }}
                <details class="mt-0.5 text-xs text-app-copy-muted">
                    <summary class="cursor-pointer">{{ $record->state_codes === $schoolGroups[$record->school_group] ? __('Whole group') : trans_choice(':count state|:count states', count($record->state_codes)) }}</summary>
                    <p class="mt-1 leading-relaxed">{{ implode(', ', $record->state_codes) }}</p>
                </details>
            </td>
            <td><x-admin.status :value="$record->status" /></td>
            <td><x-admin.timestamp :value="$record->updated_at" /></td>
            <td><x-admin.row-actions :record="$record" resource="school-holidays" /></td>
        </tr>
    @endforeach
    <x-slot:dialogs>
        @if ($draftCount)
            <flux:modal name="publish-drafts" class="max-w-md">
                <h2 class="text-lg font-semibold">{{ __('Publish all drafts for :year?', ['year' => $academicYear]) }}</h2>
                <p class="mt-2 text-sm text-app-copy-muted">{{ __('All :count drafts will be visible in the public calendar and API, including records outside these filters.', ['count' => $draftCount]) }}</p>
                <form method="POST" action="{{ route('admin.school-holidays.publish') }}" class="mt-5 flex justify-end gap-2">
                    @csrf
                    <input type="hidden" name="year" value="{{ $academicYear }}">
                    <flux:modal.close><flux:button type="button">{{ __('Cancel') }}</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">{{ __('Publish all') }}</flux:button>
                </form>
            </flux:modal>
        @endif
        <div wire:key="add-school-{{ $academicYear }}">
            <x-admin.form-dialog name="add-school" :title="__('Add School Holiday')" :description="__('Drafts stay hidden until published.')" :action="route('admin.school-holidays.store')" :submit="__('Save holiday')">
                @include('admin.school-holidays.fields', ['schoolHoliday' => new \App\Models\SchoolHoliday(['year' => $academicYear, 'school_group' => 'B', 'state_codes' => [], 'status' => 'draft', 'type' => 'term_break'])])
            </x-admin.form-dialog>
        </div>
        @if ($editingRecord)
            <div wire:key="edit-school-{{ $editing }}">
                <x-admin.form-dialog name="edit-record" edit :title="__('Edit School Holiday')" :description="__('Published changes appear in the calendar and API.')" :action="route('admin.school-holidays.update', $editingRecord)" :submit="__('Save changes')">
                    @include('admin.school-holidays.fields', ['schoolHoliday' => $editingRecord])
                </x-admin.form-dialog>
            </div>
        @endif
    </x-slot:dialogs>
</x-admin.directory>
