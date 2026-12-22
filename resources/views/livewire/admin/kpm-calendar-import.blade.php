@php
    $state = $status['state'] ?? null;
@endphp

<div>
    <flux:button :icon="$state === 'pending' ? 'loading' : 'sparkles'" wire:click="$set('open', true)">{{ $state === 'pending' ? __('Importing…') : __('Import from KPM') }}</flux:button>

    <flux:modal wire:model="open" wire:close="dismiss" class="w-full max-w-lg">
        <div wire:loading.flex wire:target="start" class="flex-col items-center gap-3 py-10 text-center" role="status">
            <flux:icon.loading class="size-10 text-brand-red" />
            <flux:heading size="lg">{{ __('Getting the calendar PDF') }}</flux:heading>
            <flux:text>{{ __('This takes a few seconds.') }}</flux:text>
        </div>

        <div wire:loading.remove wire:target="start">
            @if ($state === 'pending')
                <div wire:poll.3s class="flex flex-col items-center gap-3 py-10 text-center" role="status">
                    <flux:icon.loading class="size-10 text-brand-red" />
                    <flux:heading size="lg">{{ $status['message'] }}</flux:heading>
                    @if ($status['updated_at'] < now()->subMinutes(2)->timestamp)
                        <flux:text>{{ __('This is taking longer than usual. Check that the queue worker is running.') }}</flux:text>
                    @else
                        <flux:text>{{ __('AI is reading the dates. You can close this window; the import keeps running.') }}</flux:text>
                    @endif
                </div>
            @elseif ($state !== null)
                <div class="flex flex-col items-center gap-3 py-6 text-center" role="status">
                    <flux:icon :name="$state === 'completed' ? 'check-circle' : 'exclamation-triangle'" @class(['size-10', 'text-emerald-600' => $state === 'completed', 'text-brand-red' => $state === 'failed']) />
                    <flux:heading size="lg">{{ $state === 'completed' ? __('Import finished') : __('Import failed') }}</flux:heading>
                    <flux:text class="break-words">{{ $status['message'] }}</flux:text>
                    @if (($status['problems'] ?? []) !== [])
                        <ul class="max-h-48 w-full list-disc space-y-1 overflow-y-auto ps-5 text-start text-sm text-app-copy-muted">
                            @foreach ($status['problems'] as $problem)
                                <li>{{ $problem }}</li>
                            @endforeach
                        </ul>
                    @endif
                    @if ($state === 'completed')
                        <flux:modal.close>
                            <flux:button variant="primary">{{ __('Review drafts') }}</flux:button>
                        </flux:modal.close>
                    @else
                        <flux:button variant="primary" wire:click="dismiss">{{ __('Try again') }}</flux:button>
                    @endif
                </div>
            @else
                <form wire:submit="start" class="space-y-5">
                    <div>
                        <flux:heading size="lg">{{ __('Import from KPM') }}</flux:heading>
                        <flux:text class="mt-2">{{ __('Downloads the calendar PDF from moe.gov.my, reads it with AI, and saves the dates as drafts for you to review.') }}</flux:text>
                    </div>
                    <flux:input wire:model="year" type="number" min="2000" max="2100" :label="__('Academic year')" required />
                    <details class="group" @if ($errors->isNotEmpty() || $file) open @endif wire:ignore.self>
                        <summary class="flex cursor-pointer list-none items-center gap-1.5 text-sm font-semibold text-app-copy-muted hover:text-app-copy [&::-webkit-details-marker]:hidden">
                            <flux:icon name="chevron-right" variant="micro" class="transition-transform group-open:rotate-90" />
                            {{ __('Use my own PDF instead') }}
                        </summary>
                        <div class="mt-3">
                            <flux:input wire:model="file" type="file" accept="application/pdf" :aria-label="__('Calendar PDF')" />
                            <flux:error name="file" />
                        </div>
                    </details>
                    <div class="flex justify-end gap-2">
                        <flux:modal.close>
                            <flux:button type="button" variant="filled">{{ __('Cancel') }}</flux:button>
                        </flux:modal.close>
                        <flux:button type="submit" variant="primary" icon="sparkles" wire:loading.attr="disabled" wire:target="file">{{ __('Start import') }}</flux:button>
                    </div>
                </form>
            @endif
        </div>
    </flux:modal>
</div>
