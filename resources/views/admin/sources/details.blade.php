<div class="flex max-h-[85dvh] flex-col text-sm">
    <div class="overflow-y-auto p-5 sm:p-6">
        <header class="flex items-start gap-3 pe-8">
            <span class="rounded-xl bg-teal-500/10 p-3 text-teal-700 dark:text-teal-300">
                <flux:icon :name="$source->source_type === 'admin_csv' ? 'table-cells' : 'document-text'" />
            </span>
            <div>
                <flux:heading id="source-title" :level="$modal ? 2 : 1" size="lg" class="wrap-anywhere text-xl! font-semibold! tracking-tight">{{ $source->source_name }}</flux:heading>
                <div class="mt-1.5 flex flex-wrap items-center gap-2 text-xs text-app-copy-muted">
                    <x-admin.status :value="$source->status" />
                    {{ \App\Models\HolidaySource::TYPES[$source->source_type] ?? $source->source_type }} · {{ $source->year }}
                </div>
            </div>
        </header>
        <dl class="mt-5 grid grid-cols-2 gap-y-4 wrap-anywhere rounded-xl bg-app-surface-low/70 p-4">
            <div class="pe-3">
                <dt class="app-label mb-1.5 flex items-center gap-1.5"><flux:icon.user-circle class="size-4" />{{ __('Uploaded by') }}</dt>
                <dd class="font-medium">{{ $source->uploader?->name ?? __('Unknown') }}</dd>
            </div>
            <div class="border-s border-app-outline ps-4">
                <dt class="app-label mb-1.5 flex items-center gap-1.5"><flux:icon.clock class="size-4 shrink-0" />{{ __('Uploaded (MYT)') }}</dt>
                <dd class="font-medium [&_time]:whitespace-normal [&_time_span]:inline-block [&_time_span]:font-normal"><x-admin.timestamp :value="$source->uploaded_at ?? $source->created_at" /></dd>
            </div>
            @foreach (['source_url' => 'Source URL', 'file_path' => 'File path', 'checksum' => 'Checksum', 'notes' => 'Notes'] as $field => $label)
                @if (filled($source->$field))
                    <div class="col-span-2 border-t border-app-outline pt-3">
                        <dt class="app-label mb-1">{{ __($label) }}</dt>
                        <dd @class(['whitespace-pre-line', 'font-mono text-xs' => in_array($field, ['file_path', 'checksum'])])>{{ $source->$field }}</dd>
                    </div>
                @endif
            @endforeach
        </dl>
        <h3 class="mt-6 flex items-center gap-2 font-semibold">
            {{ __('Import batches') }} <flux:badge size="sm">{{ $source->importBatches->count() }}</flux:badge>
        </h3>
        <div class="mt-3 divide-y divide-app-outline overflow-hidden rounded-xl border border-app-outline">
            @forelse ($source->importBatches as $batch)
                <a href="{{ route('admin.batches.show', $batch) }}" wire:navigate class="group flex flex-wrap items-center gap-2 p-3 transition hover:bg-app-surface-low focus-visible:outline-offset-[-2px]">
                    <span class="me-1 hidden rounded-lg bg-app-surface-low p-2 text-app-copy-muted sm:block"><flux:icon.archive-box class="size-5" /></span>
                    <span class="me-auto font-medium">{{ __('Batch #:id', ['id' => $batch->id]) }}
                        <span class="block text-xs font-normal text-app-copy-muted">{{ trans_choice(':count row|:count rows', $batch->total_rows) }}</span>
                    </span>
                    <x-admin.status :value="$batch->status" />
                    <flux:icon.chevron-right class="size-4 text-app-copy-muted transition-transform group-hover:translate-x-0.5" />
                </a>
            @empty
                <p class="p-4 text-center text-app-copy-muted">{{ __('No import batches yet.') }}</p>
            @endforelse
        </div>
    </div>
    <footer class="flex justify-end gap-2 border-t border-app-outline px-5 py-4 sm:px-6">
        @if ($modal)
            <flux:modal.close><flux:button>{{ __('Close') }}</flux:button></flux:modal.close>
            <flux:button variant="primary" icon="arrow-down-tray" wire:click="$set('importing', true)">{{ __('Import') }}</flux:button>
        @else
            <flux:button :href="route('admin.sources.index')" wire:navigate>{{ __('All sources') }}</flux:button>
            <flux:button :href="route('admin.sources.import.create', $source)" variant="primary" icon="arrow-down-tray" wire:navigate>{{ __('Import') }}</flux:button>
        @endif
    </footer>
</div>
