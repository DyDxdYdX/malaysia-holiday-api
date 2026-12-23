@php($hasPdf = strtolower(pathinfo($source->file_path ?? '', PATHINFO_EXTENSION)) === 'pdf')
<div wire:key="import-{{ $source->id }}" class="max-h-[85dvh] overflow-y-auto" x-data="{ pdf: false, saving: false, filename: '' }" x-on:pageshow.window="saving = false">
    <header class="flex items-start gap-3 p-5 pe-12 pb-0 sm:ps-6 sm:pt-6">
        <span class="rounded-xl bg-teal-500/10 p-3 text-teal-700 dark:text-teal-300"><flux:icon.calendar-days /></span>
        <div>
            <flux:heading id="source-title" size="lg" :level="$modal ? 2 : 1" class="text-xl! font-semibold! tracking-tight">{{ __('Import holidays') }}</flux:heading>
            <p class="mt-1 wrap-anywhere text-sm text-app-copy-muted">{{ $source->source_name }}@unless (str_contains($source->source_name, (string) $source->year)) · {{ $source->year }}@endunless</p>
        </div>
    </header>
    @if ($hasPdf)
        <div class="mx-5 mt-5 flex rounded-xl bg-app-surface-low p-1 text-sm font-medium sm:mx-6">
            <button type="button" class="flex-1 rounded-lg p-2 aria-pressed:bg-app-surface-card aria-pressed:shadow-sm" x-bind:aria-pressed="!pdf" x-on:click="pdf = false">{{ __('CSV upload') }}</button>
            <button type="button" class="flex-1 rounded-lg p-2 aria-pressed:bg-app-surface-card aria-pressed:shadow-sm" x-bind:aria-pressed="pdf" x-on:click="pdf = true">{{ __('PDF extraction') }}</button>
        </div>
    @endif
    <form method="POST" action="{{ route('admin.sources.import.store', $source) }}" enctype="multipart/form-data"
        x-on:submit="if (saving) { $event.preventDefault() } else { saving = true }">
        @csrf
        <div x-show="!pdf" class="p-5 sm:px-6">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2 text-sm font-medium">
                <span>{{ __('CSV file') }}</span>
                <a class="flex items-center gap-1.5 text-xs text-teal-700 hover:underline dark:text-teal-300" href="{{ route('admin.sources.import.template', $source) }}"><flux:icon.arrow-down-tray class="size-4" />{{ __('Download Template') }}</a>
            </div>
            <label class="relative flex flex-col items-center gap-2 rounded-xl border border-dashed border-teal-600/50 bg-teal-500/5 px-4 py-6 text-center text-sm transition hover:bg-teal-500/10 focus-within:ring-2 focus-within:ring-teal-600">
                <input name="file" type="file" accept=".csv,.txt" aria-label="{{ __('CSV file') }}" aria-describedby="csv-guidance" class="absolute inset-0 size-full cursor-pointer opacity-0" x-bind:disabled="pdf" required x-on:change="filename = $el.files[0]?.name ?? ''" />
                <span class="rounded-full bg-teal-500/10 p-2.5 text-teal-700 dark:text-teal-300">
                    <flux:icon.cloud-arrow-up x-show="!filename" />
                    <flux:icon.check-circle x-show="filename" x-cloak />
                </span>
                <span x-show="!filename"><strong class="font-semibold text-teal-700 dark:text-teal-300">{{ __('Choose a file') }}</strong> {{ __('or drag it here') }}</span>
                <span role="status" class="max-w-full wrap-anywhere font-medium empty:hidden" x-text="filename"></span>
                <span id="csv-guidance" class="text-xs text-app-copy-muted">{{ __('CSV or TXT · Up to 10 MB · Dates: YYYY-MM-DD') }}</span>
            </label>
            <flux:error name="file" />
            <p class="mt-4 flex items-start gap-2 text-sm text-app-copy-muted"><flux:icon.information-circle class="mt-0.5 size-4 shrink-0" />{{ __('You can review the imported holidays before publishing.') }}</p>
        </div>
        @if ($hasPdf)
            <div x-show="pdf" x-cloak class="space-y-3 p-5">
                <p class="wrap-anywhere rounded-lg bg-app-surface-low p-3 font-mono text-xs">{{ basename($source->file_path) }}</p>
                <flux:text>{{ __('Queue text extraction from the stored PDF, then review draft rows before publishing.') }}</flux:text>
            </div>
        @endif
        <footer class="sticky bottom-0 flex justify-end gap-2 border-t border-app-outline bg-app-surface-card px-5 py-4 sm:px-6">
            @if ($modal)
                <flux:modal.close><flux:button type="button" x-bind:disabled="saving">{{ __('Cancel') }}</flux:button></flux:modal.close>
            @else
                <flux:button :href="route('admin.sources.index')" wire:navigate>{{ __('Cancel') }}</flux:button>
            @endif
            <flux:button type="submit" variant="primary" icon="archive-box-arrow-down" x-show="!pdf" x-bind:disabled="saving || pdf">{{ __('Run CSV Import') }}</flux:button>
            @if ($hasPdf)
                <flux:button type="submit" formaction="{{ route('admin.sources.import.pdf', $source) }}" variant="primary" icon="sparkles" x-show="pdf" x-cloak x-bind:disabled="saving || !pdf">{{ __('Extract PDF') }}</flux:button>
            @endif
        </footer>
    </form>
</div>
