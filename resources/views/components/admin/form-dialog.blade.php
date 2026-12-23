@props(['name', 'title', 'description', 'action', 'submit', 'edit' => false, 'onClose' => null])
<flux:modal :name="$name" :dismissible="false" :closable="false" :wire:close="$onClose" class="w-[calc(100vw-2rem)] min-w-0! max-w-xl overflow-hidden bg-app-surface-card! p-0!">
    <form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="flex max-h-[90dvh] flex-col"
        x-data="{ saving: false, errors: [] }" x-init="$el.closest('dialog').setAttribute('aria-label', $refs.title.textContent)"
        x-on:submit.prevent="
            if (saving) return;
            saving = true;
            errors = [];
            try {
                const response = await fetch($el.getAttribute('action'), { method: 'POST', body: new FormData($el), headers: { Accept: 'application/json' }, redirect: 'error' });
                const result = await response.json();
                if (response.ok) {
                    $flux.modal('{{ $name }}').close();
                    $flux.toast({ text: result.message, variant: 'success' });
                    @unless ($onClose)
                        Livewire.navigate(result.url ?? location.href);
                    @endunless
                } else {
                    errors = response.status === 422 ? Object.values(result.errors).flat() : ['Could not save. Check your session and try again.'];
                }
            } catch {
                errors = ['Could not confirm the save. Check your records before retrying.'];
            } finally {
                saving = false;
                if (errors.length) $nextTick(() => $refs.errors.focus());
            }">
        @csrf
        @if ($edit) @method('PUT') @endif
        <header class="flex items-start justify-between gap-3 border-b border-app-outline p-5">
            <div>
                <h2 x-ref="title" class="text-lg font-semibold tracking-tight">{{ $title }}</h2>
                <p class="mt-1 text-sm text-app-copy-muted">{{ $description }}</p>
            </div>
            <flux:modal.close><flux:button type="button" variant="ghost" size="sm" icon="x-mark" :aria-label="__('Close')" x-bind:disabled="saving" /></flux:modal.close>
        </header>
        <div class="min-h-0 overflow-y-auto overscroll-contain p-5">
            <div x-show="errors.length" x-cloak x-ref="errors" role="alert" tabindex="-1" class="mb-4 rounded-lg bg-red-500/10 p-3 text-sm text-red-700 dark:text-red-300">
                <template x-for="message in errors"><p x-text="message"></p></template>
            </div>
            <div class="app-form-grid gap-4! sm:grid-cols-2 [&>[data-flux-field]:has(.app-form-field-full)]:col-span-full">{{ $slot }}</div>
        </div>
        <footer class="flex justify-end gap-2 border-t border-app-outline bg-app-surface-low/40 p-4">
            <flux:modal.close><flux:button type="button" x-bind:disabled="saving">{{ __('Cancel') }}</flux:button></flux:modal.close>
            <flux:button type="submit" variant="primary" x-bind:disabled="saving"><span x-show="!saving">{{ $submit }}</span><span x-cloak x-show="saving">{{ __('Saving…') }}</span></flux:button>
        </footer>
    </form>
</flux:modal>
