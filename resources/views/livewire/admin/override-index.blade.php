<x-admin.directory :title="__('Holiday Overrides')" :description="__('Review corrections to published holidays and the reasons for each change.')"
    :records="$overrides" :columns="['Effective date', 'Holiday', 'State', 'Action', 'Approved by', 'Approved (MYT)', 'Manage']" :placeholder="__('Holiday or reason')">
    <x-slot:actions>
        <flux:button variant="primary" icon="pencil-square" x-on:click="$dispatch('create-override')" aria-haspopup="dialog">{{ __('Create Override') }}</flux:button>
    </x-slot:actions>
    <x-slot:filters>
        <div class="flex-[1_1_9rem]"><flux:input wire:model.live.debounce.350ms="year" type="number" min="2000" max="2100" :label="__('Year')" :placeholder="__('Enter year')" /></div>
        <div class="flex-[1_1_12rem]">
            <flux:select wire:model.live="stateCode" :label="__('State')">
                <option value="">{{ __('All states') }}</option>
                @foreach ($stateOptions as $code => $name)<option value="{{ $code }}">{{ $code }} · {{ $name }}</option>@endforeach
            </flux:select>
        </div>
        <div class="flex-[1_1_12rem]">
            <flux:select wire:model.live="action" :label="__('Action')">
                <option value="">{{ __('All actions') }}</option>
                @foreach (['add', 'remove', 'replace', 'rename', 'mark_subject_to_change'] as $value)<option value="{{ $value }}">{{ str($value)->replace('_', ' ')->ucfirst() }}</option>@endforeach
            </flux:select>
        </div>
    </x-slot:filters>
    @foreach ($overrides as $record)
        <tr wire:key="override-{{ $record->id }}">
            <td class="whitespace-nowrap tabular-nums"><span class="font-medium">{{ $record->date->format('j M Y') }}</span><p class="app-label mt-0.5">{{ $record->date->format('l') }}</p></td>
            <td class="min-w-52 max-w-xs wrap-anywhere">
                <p class="font-medium">{{ $record->name }}</p>
                @if (isset($originals[$record->id]['name'], $originals[$record->id]['date']))
                    <p class="app-label mt-1">{{ __('Original') }}: {{ $originals[$record->id]['name'] }} · {{ $originals[$record->id]['date'] }}</p>
                @elseif ($record->holiday && $record->holiday->name !== $record->name)
                    <p class="app-label mt-1">{{ __('Linked holiday: :name', ['name' => $record->holiday->name]) }}</p>
                @endif
                @if ($record->reason)<p class="mt-1 text-xs text-app-copy-muted">{{ $record->reason }}</p>@endif
            </td>
            <td>{{ $stateOptions[$record->state_code] ?? $record->state_code }}</td>
            <td><x-admin.status :value="$record->action" /></td>
            <td>{{ $record->approver?->name ?? '—' }}</td>
            <td><x-admin.timestamp :value="$record->approved_at" /></td>
            <td><x-admin.row-actions :record="$record" resource="overrides" /></td>
        </tr>
    @endforeach
    <x-slot:dialogs>
        @if ($editingRecord)
            <div wire:key="edit-override-{{ $editing }}">
                <x-admin.form-dialog name="edit-record" edit :title="__('Edit Override')" :description="__('Saving applies the correction immediately to the linked record.')" :action="route('admin.overrides.update', $editingRecord)" :submit="__('Apply changes')">
                    @include('admin.overrides.fields', ['override' => $editingRecord])
                </x-admin.form-dialog>
            </div>
        @endif
    </x-slot:dialogs>
</x-admin.directory>
