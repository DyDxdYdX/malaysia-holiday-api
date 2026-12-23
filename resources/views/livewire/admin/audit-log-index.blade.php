<x-admin.directory :title="__('Audit Logs')" :description="__('Review administrative changes and compare recorded values.')"
    :records="$auditLogs" :columns="['Timestamp (MYT)', 'Actor', 'Activity', 'Record', 'Details']" :search-label="__('Actor')" :placeholder="__('Search by name')">
    <x-slot:filters>
        <div class="min-w-0 flex-[1_1_12rem]">
            <flux:select wire:model.live="action" :label="__('Activity')">
                <option value="">{{ __('All activities') }}</option>
                @foreach ($actions as $value)<option value="{{ $value }}">{{ str($value)->replace(['_', '.'], ' ')->ucfirst() }}</option>@endforeach
            </flux:select>
        </div>
        <div class="min-w-0 flex-[1_1_10rem]">
            <flux:select wire:model.live="entity" :label="__('Record type')">
                <option value="">{{ __('All records') }}</option>
                @foreach ($entities as $value)<option value="{{ $value }}">{{ str($value)->replace('_', ' ')->ucfirst() }}</option>@endforeach
            </flux:select>
        </div>
        <div class="flex-[1_1_10rem]"><flux:input wire:model.live="from" type="date" :label="__('From (MYT)')" :max="$to ?: null" /></div>
        <div class="flex-[1_1_10rem]"><flux:input wire:model.live="to" type="date" :label="__('To (MYT)')" :min="$from ?: null" /></div>
    </x-slot:filters>
    @foreach ($auditLogs as $log)
        @php
            $activity = str($log->action)->replace(['_', '.'], ' ')->ucfirst();
            $before = $log->old_values ?? [];
            $after = $log->new_values ?? [];
            $fields = array_keys($before + $after);
            $recordName = $after['name'] ?? $after['source_name'] ?? $before['name'] ?? $before['source_name'] ?? null;
        @endphp
        <tr wire:key="log-{{ $log->id }}">
            <td><x-admin.timestamp :value="$log->created_at" seconds /></td>
            <td class="min-w-40">
                <div class="flex items-center gap-2.5">
                    @if ($log->actor)<flux:avatar size="sm" :name="$log->actor->name" :initials="$log->actor->initials()" class="rounded-md!" />@endif
                    {{ $log->actor?->name ?? __('System') }}
                </div>
            </td>
            <td class="font-medium">{{ $activity }}</td>
            <td class="max-w-64 wrap-anywhere">
                {{ str($log->entity_type)->replace('_', ' ')->ucfirst() }} @if ($log->entity_id)<span class="text-app-copy-muted">#{{ $log->entity_id }}</span>@endif
                @if (is_string($recordName))<p class="app-label mt-0.5">{{ $recordName }}</p>@endif
            </td>
            <td class="text-end">
                <flux:modal.trigger :name="'changes-'.$log->id">
                    <flux:button size="sm" icon="arrows-right-left">{{ __('View changes') }}</flux:button>
                </flux:modal.trigger>
                <flux:modal :name="'changes-'.$log->id" class="w-[calc(100vw-2rem)] min-w-0! max-w-2xl overflow-hidden bg-app-surface-card! p-0! text-start">
                    <header class="border-b border-app-outline p-5 pe-12">
                        <h2 class="text-lg font-semibold">{{ $activity }}</h2>
                        <p class="mt-1 text-sm text-app-copy-muted">{{ $log->actor?->name ?? __('System') }} · {{ $log->created_at?->copy()->timezone('Asia/Kuala_Lumpur')->format('j M Y, g:i:s A') }} MYT</p>
                    </header>
                    <div class="max-h-[62dvh] overflow-y-auto" x-data="{ feedback: '' }" x-init="$el.closest('dialog').addEventListener('close', () => { feedback = ''; $el.scrollTop = 0 })">
                        <table class="w-full table-fixed text-start text-sm">
                            <thead class="sticky top-0 bg-app-surface-low text-xs">
                                <tr><th class="w-1/4 text-start">{{ __('Field') }}</th><th class="text-start">{{ __('Before') }}</th><th class="text-start">{{ __('After') }}</th></tr>
                            </thead>
                            <tbody>
                                @forelse ($fields as $field)
                                    @php
                                        $changed = !array_key_exists($field, $before) || !array_key_exists($field, $after) || $before[$field] !== $after[$field];
                                    @endphp
                                    <tr class="wrap-anywhere">
                                        <th scope="row" class="border-t border-app-outline text-start font-medium">{{ str($field)->replace('_', ' ')->ucfirst() }}</th>
                                        @foreach ([$before, $after] as $values)
                                            <td @class(['text-start', 'bg-rose-500/5' => $changed && $loop->first && array_key_exists($field, $values), 'bg-teal-500/10' => $changed && $loop->last && array_key_exists($field, $values)])>
                                                @if (!array_key_exists($field, $values))
                                                    <span class="text-app-copy-muted">—</span>
                                                @elseif (is_array($values[$field]))
                                                    @foreach (\Illuminate\Support\Arr::dot($values[$field]) as $key => $item)
                                                        <p>{{ is_numeric($key) ? '' : $key.': ' }}{{ is_string($item) ? $item : json_encode($item) }}</p>
                                                    @endforeach
                                                @else
                                                    {{ is_string($values[$field]) ? $values[$field] : json_encode($values[$field]) }}
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="text-center text-app-copy-muted">{{ __('No field values recorded.') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                        <div class="flex items-center justify-between gap-2 border-t border-app-outline px-5 py-3">
                            <h3 class="text-sm font-semibold">{{ __('Raw JSON') }}</h3>
                            <flux:button size="sm" icon="clipboard-document" x-on:click="async () => {
                                try {
                                    await navigator.clipboard.writeText($refs.payload.textContent);
                                    feedback = 'Copied';
                                } catch {
                                    feedback = 'Clipboard unavailable. Select and copy the JSON below.';
                                }
                            }">{{ __('Copy JSON') }}</flux:button>
                        </div>
                        <p role="status" class="px-5 pb-2 text-xs text-app-copy-muted empty:hidden" x-text="feedback"></p>
                        <pre tabindex="0" x-ref="payload" class="overflow-x-auto bg-app-surface-low p-5 font-mono text-xs leading-5 select-text">{{ json_encode(['old_values' => $log->old_values, 'new_values' => $log->new_values], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) }}</pre>
                    </div>
                    <footer class="flex justify-end border-t border-app-outline p-4"><flux:modal.close><flux:button>{{ __('Close') }}</flux:button></flux:modal.close></footer>
                </flux:modal>
            </td>
        </tr>
    @endforeach
</x-admin.directory>
