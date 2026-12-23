<x-admin.directory :title="__('Import Sources')" :description="__('Manage official documents and references used for holiday imports.')"
    :records="$sources" :columns="['Source', 'Year', 'Status', 'Batches', 'Uploaded by', 'Uploaded (MYT)', 'Actions']" :placeholder="__('Source name')">
    <x-slot:actions>
        <flux:modal.trigger name="upload-source">
            <flux:button variant="primary" icon="arrow-up-tray">{{ __('Upload Source') }}</flux:button>
        </flux:modal.trigger>
    </x-slot:actions>
    <x-slot:filters>
        <div class="flex-[1_1_9rem]"><flux:input wire:model.live.debounce.350ms="year" type="number" min="2000" max="2100" :label="__('Year')" :placeholder="__('Enter year')" /></div>
        <div class="flex-[1_1_12rem]">
            <flux:select wire:model.live="type" :label="__('Source type')">
                <option value="">{{ __('All types') }}</option>
                @foreach (\App\Models\HolidaySource::TYPES as $key => $label)<option value="{{ $key }}">{{ __($label) }}</option>@endforeach
            </flux:select>
        </div>
        <div class="flex-[1_1_10rem]">
            <flux:select wire:model.live="status" :label="__('Status')">
                <option value="">{{ __('All statuses') }}</option>
                @foreach (['draft', 'active'] as $value)<option value="{{ $value }}">{{ ucfirst($value) }}</option>@endforeach
            </flux:select>
        </div>
    </x-slot:filters>
    @foreach ($sources as $source)
        <tr wire:key="source-{{ $source->id }}">
            <td class="min-w-52 max-w-sm">
                <div class="flex items-center gap-3">
                    <span class="rounded-md bg-app-surface-low p-2 text-app-copy-muted">
                        <flux:icon :name="match ($source->source_type) { 'admin_csv' => 'table-cells', 'state_page', 'third_party_reference' => 'link', default => 'document-text' }" class="size-4" />
                    </span>
                    <div class="wrap-anywhere">
                        <a href="{{ route('admin.sources.show', $source) }}" wire:click.prevent="showSource({{ $source->id }})" class="admin-action-link">{{ $source->source_name }}</a>
                        <p class="app-label mt-0.5">{{ \App\Models\HolidaySource::TYPES[$source->source_type] ?? $source->source_type }}</p>
                    </div>
                </div>
            </td>
            <td>{{ $source->year }}</td>
            <td><x-admin.status :value="$source->status" /></td>
            <td class="tabular-nums">{{ number_format($source->import_batches_count) }}</td>
            <td>{{ $source->uploader?->name ?? '—' }}</td>
            <td><x-admin.timestamp :value="$source->uploaded_at ?? $source->created_at" /></td>
            <td><div class="flex justify-end gap-2">
                <flux:button size="sm" icon="eye" wire:click="showSource({{ $source->id }})">{{ __('View') }}</flux:button>
                <flux:button size="sm" icon="arrow-down-tray" :href="route('admin.sources.import.create', $source)" wire:click.prevent="showSource({{ $source->id }}, true)">{{ __('Import') }}</flux:button>
            </div></td>
        </tr>
    @endforeach
    <x-slot:dialogs>
        <flux:modal name="source-details" wire:close="closeSource" aria-labelledby="source-title" class="w-[calc(100vw-2rem)] min-w-0! max-w-xl overflow-hidden bg-app-surface-card! p-0!">
            @if ($selectedSource && $importing)
                @include('admin.imports.form', ['source' => $selectedSource, 'modal' => true])
            @elseif ($selectedSource)
                @include('admin.sources.details', ['source' => $selectedSource, 'modal' => true])
            @endif
        </flux:modal>
        <x-admin.form-dialog name="upload-source" :title="__('Upload Source')" :description="__('Attach a PDF, CSV or text file up to 10 MB, or save a web reference.')" :action="route('admin.sources.store')" :submit="__('Save source')">
            @include('admin.sources.fields')
        </x-admin.form-dialog>
    </x-slot:dialogs>
</x-admin.directory>
