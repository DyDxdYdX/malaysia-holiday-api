<x-admin.directory :title="__('Import Batches')" :description="__('Check validation results and review imported records before publication.')"
    :records="$batches" :columns="['Batch', 'Source', 'Validation', 'Status', 'Imported by', 'Imported (MYT)', 'Action']" :placeholder="__('Batch ID or source name')">
    <x-slot:filters>
        <div class="flex-[1_1_9rem]"><flux:input wire:model.live.debounce.350ms="year" type="number" min="2000" max="2100" :label="__('Year')" :placeholder="__('Enter year')" /></div>
        <div class="flex-[1_1_10rem]">
            <flux:select wire:model.live="method" :label="__('Method')">
                <option value="">{{ __('All methods') }}</option>
                <option value="csv">CSV</option>
                <option value="pdf_ai">{{ __('PDF extraction') }}</option>
            </flux:select>
        </div>
        <div class="flex-[1_1_11rem]">
            <flux:select wire:model.live="status" :label="__('Status')">
                <option value="">{{ __('All statuses') }}</option>
                @foreach (['draft', 'parsed', 'review_required', 'approved', 'published', 'rejected'] as $value)<option value="{{ $value }}">{{ str($value)->replace('_', ' ')->ucfirst() }}</option>@endforeach
            </flux:select>
        </div>
    </x-slot:filters>
    @foreach ($batches as $batch)
        <tr wire:key="batch-{{ $batch->id }}">
            <td class="whitespace-nowrap">
                <a class="admin-action-link" href="{{ route('admin.batches.show', $batch) }}" wire:navigate>#{{ $batch->id }}</a>
                <p class="app-label mt-0.5">{{ $batch->import_method === 'pdf_ai' ? __('PDF extraction') : strtoupper($batch->import_method) }}</p>
            </td>
            <td class="min-w-44 max-w-xs wrap-anywhere"><p class="font-medium">{{ $batch->source?->source_name ?? __('Unknown source') }}</p><p class="app-label mt-0.5">{{ $batch->year }}</p></td>
            <td class="min-w-44 tabular-nums">
                @if ($batch->total_rows)
                    <p class="text-xs font-medium">{{ number_format($batch->valid_rows) }}/{{ number_format($batch->total_rows) }} {{ __('valid') }}</p>
                    <progress aria-label="{{ __('Valid rows') }}" value="{{ $batch->valid_rows }}" max="{{ $batch->total_rows }}" class="mt-1.5 block h-1.5 w-32 appearance-none overflow-hidden rounded-full bg-app-surface-low [&::-webkit-progress-bar]:bg-app-surface-low [&::-webkit-progress-value]:bg-teal-600 [&::-moz-progress-bar]:bg-teal-600"></progress>
                    @if ($batch->invalid_rows || $batch->warning_rows)
                        <div class="mt-1 flex flex-wrap gap-2 text-xs">
                            @if ($batch->invalid_rows)<span class="text-rose-700 dark:text-rose-300">{{ trans_choice(':count error|:count errors', $batch->invalid_rows) }}</span>@endif
                            @if ($batch->warning_rows)<span class="text-amber-700 dark:text-amber-300">{{ trans_choice(':count warning|:count warnings', $batch->warning_rows) }}</span>@endif
                        </div>
                    @endif
                @else
                    <span class="app-label">{{ $batch->failed_at ? __('Extraction failed') : __('No rows yet') }}</span>
                @endif
            </td>
            <td><x-admin.status :value="$batch->status" /></td>
            <td>{{ $batch->importer?->name ?? '—' }}</td>
            <td><x-admin.timestamp :value="$batch->imported_at ?? $batch->created_at" /></td>
            <td class="text-end"><flux:button size="sm" icon="document-text" :href="route('admin.batches.show', $batch)" wire:navigate>{{ in_array($batch->status, ['published', 'rejected']) ? __('View') : __('Review') }}</flux:button></td>
        </tr>
    @endforeach
</x-admin.directory>
