@props(['override' => false, 'holidays' => null])
@php
    $dialog = $override ? 'create-override' : 'manual-holiday';
    $states = \App\Support\MalaysiaStates::options();
@endphp
<flux:modal :name="$dialog" :dismissible="false" :closable="false" class="w-[calc(100vw-2rem)] min-w-0! max-w-xl overflow-hidden rounded-xl! bg-app-surface-card! p-0! backdrop:bg-black/35">
    <form x-data="{
        saving: false, errors: [], selected: [], action: '', original: null,
        open(holiday = null) {
            this.$root.reset();
            this.$root.closest('dialog').setAttribute('aria-labelledby', '{{ $dialog }}-title');
            this.errors = [];
            this.selected = [];
            this.action = holiday || !@js($override) ? 'replace' : 'add';
            this.prefill(holiday);
            this.$flux.modal('{{ $dialog }}').show();
            this.$nextTick(() => {
                this.$refs.body.scrollTop = 0;
                if (this.$root.elements.namedItem('action')) this.$root.elements.namedItem('action').value = this.action;
            });
        },
        prefill(holiday) {
            this.original = holiday;
            this.$root.elements.namedItem('name').value = holiday?.name ?? '';
            this.$root.elements.namedItem('date').value = holiday?.date ?? '';
            if (this.$root.elements.namedItem('state_code')) this.$root.elements.namedItem('state_code').value = holiday?.state ?? '';
        },
        async save() {
            if (this.saving) return;
            this.saving = true;
            this.errors = [];
            try {
                const data = new FormData(this.$root);
                data.set('year', this.$root.elements.namedItem('date').value.slice(0, 4));
                const response = await fetch(this.$root.getAttribute('action'), {
                    method: 'POST', body: data, headers: { Accept: 'application/json' }, redirect: 'error'
                });
                const result = await response.json();
                if (response.status === 201) {
                    this.$flux.modal('{{ $dialog }}').close();
                    this.$flux.toast({ text: result.message, variant: 'success' });
                    Livewire.navigate(location.href);
                    return;
                }
                this.errors = response.status === 422 ? Object.values(result.errors).flat() : ['Could not save. Check your session and try again.'];
            } catch {
                this.errors = ['Could not confirm the save. Check your records before retrying.'];
            } finally {
                this.saving = false;
                this.$nextTick(() => this.$refs.errors?.focus());
            }
        }
    }" x-on:{{ $dialog }}.window="open($event.detail.holiday)" method="POST" action="{{ route($override ? 'admin.overrides.store' : 'admin.holidays.store') }}" x-on:submit.prevent="save()" class="flex max-h-[min(90dvh,52rem)] flex-col">
        @csrf
        <header class="flex items-start gap-3 border-b border-app-outline p-4 sm:px-6 sm:py-5">
            <span class="hidden size-10 shrink-0 place-items-center rounded-lg border border-app-outline sm:grid">
                <flux:icon :name="$override ? 'adjustments-horizontal' : 'calendar-days'" class="size-5" />
            </span>
            <div class="flex-1">
                <h2 id="{{ $dialog }}-title" class="text-lg font-semibold tracking-tight">{{ $override ? __('Create override') : __('Add manual holiday') }}</h2>
                <p class="mt-0.5 text-sm text-app-copy-muted">{{ $override ? __('Changes apply immediately and keep the original import history.') : __('Publish a holiday for selected states and territories.') }}</p>
            </div>
            <flux:modal.close><flux:button variant="ghost" size="sm" icon="x-mark" :aria-label="__('Close')" x-bind:disabled="saving" /></flux:modal.close>
        </header>
        <div x-ref="body" class="grid min-h-0 gap-4 overflow-y-auto overscroll-contain p-4 sm:p-6">
            <div x-show="errors.length" x-cloak x-ref="errors" tabindex="-1" role="alert" class="rounded-lg bg-red-500/10 p-3 text-sm text-red-700 dark:text-red-300">
                <template x-for="message in errors"><p x-text="message"></p></template>
            </div>
            @if ($override)
                @if ($holidays !== null)
                    <flux:select :label="__('Published holiday')" x-on:change="prefill($event.target.value ? JSON.parse($event.target.value) : null); action = original ? 'replace' : 'add'">
                        <option value="">{{ __('Add a new holiday') }}</option>
                        @foreach ($holidays as $holiday)
                            <option value="{{ json_encode(['id' => $holiday->id, 'name' => $holiday->name, 'date' => $holiday->date->toDateString(), 'state' => $holiday->stateCodes()[0] ?? '', 'states' => $holiday->stateCodes()]) }}">{{ $holiday->date->format('j M Y') }} · {{ $holiday->name }}</option>
                        @endforeach
                    </flux:select>
                    @if ($holidays->count() === 100)
                        <p class="text-xs text-app-copy-muted">{{ __('Showing the latest 100 holidays. For older dates, create an override from Holiday Records.') }}</p>
                    @endif
                @endif
                <input type="hidden" name="holiday_id" x-bind:value="action === 'add' ? '' : original?.id">
                <div x-show="original" class="rounded-lg bg-app-surface-low px-4 py-3 text-sm">
                    <p class="font-medium wrap-anywhere" x-text="original?.name"></p>
                    <p class="mt-1 text-xs text-app-copy-muted" x-text="original?.date + ' · ' + original?.states.join(', ')"></p>
                    <p x-show="original?.states.length > 1 && action !== 'add'" class="mt-2 text-xs text-amber-800 dark:text-amber-300">{{ __('This changes the entire holiday record across all listed states.') }}</p>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:select name="action" x-model="action" :label="__('Action')" required>
                        @foreach (['add' => 'Add holiday', 'replace' => 'Replace', 'rename' => 'Rename', 'remove' => 'Remove', 'mark_subject_to_change' => 'Mark subject to change'] as $value => $label)
                            <option value="{{ $value }}" x-bind:disabled="!original && '{{ $value }}' !== 'add'">{{ __($label) }}</option>
                        @endforeach
                    </flux:select>
                    <flux:select name="state_code" :label="__('State')" required>
                        <option value="">{{ __('Select state') }}</option>
                        @foreach ($states as $code => $label)
                            <option value="{{ $code }}">{{ $label }}</option>
                        @endforeach
                    </flux:select>
                </div>
            @endif
            <div class="grid gap-4 sm:grid-cols-[1fr_11rem]">
                <flux:input name="name" :label="__('Holiday name')" :placeholder="__('Enter holiday name')" maxlength="255" required x-bind:readonly="['remove', 'mark_subject_to_change'].includes(action)" />
                <flux:input name="date" type="date" min="2000-01-01" max="2100-12-31" :label="__('Date')" required x-bind:readonly="['remove', 'rename', 'mark_subject_to_change'].includes(action)" />
            </div>
            @if ($override)
                <flux:textarea name="reason" :label="__('Reason')" :placeholder="__('What changed and why?')" rows="2" maxlength="5000" required />
                <flux:input name="source_url" type="url" :label="__('Source URL (optional)')" placeholder="https://" maxlength="2048" />
            @else
                <div class="grid grid-cols-2 gap-4">
                    <flux:select name="scope" :label="__('Scope')" required>
                        @foreach (['custom', 'federal', 'state'] as $scope)
                            <option value="{{ $scope }}">{{ ucfirst($scope) }}</option>
                        @endforeach
                    </flux:select>
                    <flux:select name="type" :label="__('Type')" required>
                        @foreach (['custom', 'federal', 'state', 'replacement', 'additional'] as $type)
                            <option value="{{ $type }}">{{ ucfirst($type) }}</option>
                        @endforeach
                    </flux:select>
                </div>
                <fieldset class="min-w-0">
                    <legend class="sr-only">{{ __('States and territories') }}</legend>
                    <div class="mb-2 flex items-center justify-between text-sm font-medium">
                        <span>{{ __('States and territories') }} <span class="ms-1 text-xs text-app-copy-muted" x-text="selected.length + '/{{ count($states) }}'"></span></span>
                        <button type="button" class="cursor-pointer text-xs underline underline-offset-4" x-on:click="selected = selected.length === {{ count($states) }} ? [] : @js(array_keys($states))" x-text="selected.length === {{ count($states) }} ? 'Clear all' : 'Select all'"></button>
                    </div>
                    <div class="grid grid-cols-2 gap-x-3 gap-y-1 rounded-lg border border-app-outline p-3 sm:grid-cols-3">
                        @foreach ($states as $code => $label)
                            <label class="flex cursor-pointer items-center gap-2 py-1 text-[13px]">
                                <input type="checkbox" name="state_codes[]" value="{{ $code }}" x-model="selected" class="size-4 shrink-0 accent-teal-700">{{ $label }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                <flux:textarea name="source_note" :label="__('Source note (optional)')" :placeholder="__('Circular, gazette or reference')" rows="2" maxlength="5000" />
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_subject_to_change" value="1" class="size-4 accent-teal-700">{{ __('Subject to change') }}</label>
            @endif
        </div>
        <footer class="flex justify-end gap-2 border-t border-app-outline bg-app-surface-low/40 px-4 py-4 sm:px-6">
            <flux:modal.close><flux:button type="button" x-bind:disabled="saving">{{ __('Cancel') }}</flux:button></flux:modal.close>
            <flux:button type="submit" variant="primary" x-show="action !== 'remove'" x-bind:disabled="saving">
                <span x-show="!saving">{{ $override ? __('Apply override') : __('Publish holiday') }}</span>
                <span x-show="saving" x-cloak>{{ __('Saving…') }}</span>
            </flux:button>
            @if ($override)
                <flux:button type="submit" variant="danger" x-show="action === 'remove'" x-cloak x-bind:disabled="saving">
                    <span x-show="!saving">{{ __('Remove holiday') }}</span>
                    <span x-show="saving" x-cloak>{{ __('Saving…') }}</span>
                </flux:button>
            @endif
        </footer>
    </form>
</flux:modal>
