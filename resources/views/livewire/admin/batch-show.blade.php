<div class="admin-page min-w-0 @container">
    <div class="admin-header">
        <div>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="app-page-title">{{ __('Batch #:id', ['id' => $batch->id]) }}</h1>
                <x-admin.status :value="$batch->status" />
            </div>
            <p class="app-page-copy mt-1.5 flex flex-wrap items-center gap-2 wrap-anywhere">
                <flux:icon.document-text class="size-4" />
                {{ $batch->source?->source_name }} · {{ $batch->year }} · {{ strtoupper(str_replace('_', ' ', $batch->import_method)) }}
            </p>
            @if ($batch->provider || $batch->model)
                <p class="app-page-copy mt-1">{{ $batch->provider }} · {{ $batch->model }}</p>
            @endif
        </div>

        @php
            $hasHolidaysMissingStates = $batch->holidays
                ->where('status', '!=', 'cancelled')
                ->contains(function ($holiday): bool {
                    return empty($holiday->stateCodes());
                });
            $hasDraftHolidays = $batch->holidays->where('status', 'draft')->isNotEmpty();
            $isPublishDisabled = $batch->status === 'published'
                || $batch->invalid_rows > 0
                || $hasHolidaysMissingStates
                || $hasDraftHolidays;
        @endphp

        <div class="flex items-center gap-3">
            <flux:button
                :href="route('admin.batches.export-pdf', $batch)"
                target="_blank"
                icon="arrow-down-tray"
                variant="outline"
                class="cursor-pointer"
            >
                {{ __('Export PDF') }}
            </flux:button>
            @if ($batch->status !== 'published')
                <flux:button
                    wire:click="publish"
                    variant="primary"
                    icon="check-circle"
                    :disabled="$isPublishDisabled"
                    class="cursor-pointer"
                >
                    {{ __('Publish') }}
                </flux:button>
            @endif
        </div>
    </div>

    @if ($batch->failed_at)
        <div class="app-section border-brand-red/30">
            <p class="app-label text-brand-red">{{ __('Extraction failed') }}</p>
            <p class="mt-2 text-app-copy">{{ $batch->failure_reason }}</p>
        </div>
    @endif

    @if ($isPdfExtractionPending)
        <div wire:poll.5s="loadBatchRelations" class="app-section flex items-center gap-4 border-brand-gold/40">
            <div class="flex size-11 shrink-0 items-center justify-center rounded-full bg-brand-gold/10 text-brand-gold">
                <flux:icon.loading class="size-5" />
            </div>
            <div>
                <p class="font-semibold text-brand-navy dark:text-white">{{ __('PDF extraction in progress') }}</p>
                <p class="app-page-copy mt-1">{{ __('Gemini is extracting holiday rows from the source PDF. This page will refresh automatically.') }}</p>
            </div>
        </div>
    @endif

    <dl class="app-card grid grid-cols-2 gap-px overflow-hidden bg-app-outline! @2xl:grid-cols-4">
        @foreach ([
            [__('Total rows'), $batch->total_rows, 'table-cells', 'bg-sky-500/10 text-sky-700 dark:text-sky-300'],
            [__('Valid'), $batch->valid_rows, 'check-circle', 'bg-teal-500/10 text-teal-700 dark:text-teal-300'],
            [__('Invalid'), $batch->invalid_rows, 'x-circle', 'bg-rose-500/10 text-rose-700 dark:text-rose-300'],
            [__('Warnings'), $batch->warning_rows, 'exclamation-triangle', 'bg-amber-500/10 text-amber-700 dark:text-amber-300'],
        ] as [$label, $count, $icon, $color])
            <div class="relative bg-app-surface-card py-4 ps-14 pe-2 @lg:ps-19">
                <dt class="text-xs font-medium text-app-copy-muted">
                    <span class="absolute start-3 top-1/2 -translate-y-1/2 rounded-xl p-2 @lg:start-5 @lg:p-2.5 {{ $color }}"><flux:icon :name="$icon" class="size-5" /></span>
                    {{ $label }}
                </dt>
                <dd class="mt-0.5 text-xl font-semibold tabular-nums">{{ number_format($count) }}</dd>
            </div>
        @endforeach
    </dl>

    <div class="min-w-0 space-y-4">
        @if (session()->has('status'))
            <div class="flex items-center gap-2 rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-800 dark:border-green-800/30 dark:bg-green-950/30 dark:text-green-400">
                <flux:icon.check-circle class="size-5 shrink-0" />
                <div>{{ session('status') }}</div>
            </div>
        @endif

        @if (session()->has('error'))
            <div class="flex items-center gap-2 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-brand-red dark:border-red-800/30 dark:bg-red-950/30 dark:text-red-400">
                <flux:icon.exclamation-circle class="size-5 shrink-0" />
                <div>{{ session('error') }}</div>
            </div>
        @endif

        <div class="flex gap-4 border-b border-app-outline sm:gap-6">
            <button
                type="button"
                wire:click="$set('activeTab', 'approvals')"
                aria-pressed="{{ $activeTab === 'approvals' ? 'true' : 'false' }}"
                class="-mb-px flex cursor-pointer items-center gap-2 border-b-2 border-transparent py-3 text-sm font-medium text-app-copy-muted hover:text-app-copy aria-pressed:border-teal-600 aria-pressed:text-teal-700 dark:aria-pressed:text-teal-300"
            >
                <flux:icon.calendar-days class="hidden size-4 sm:block" /> {{ __('Holidays for Review') }}
                <span class="ml-1.5 rounded-full bg-slate-100 px-1.5 py-0.5 text-xs font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-400">
                    {{ $batch->holidays->whereIn('status', ['draft', 'confirmed'])->count() }}
                </span>
            </button>
            <button
                type="button"
                wire:click="$set('activeTab', 'audit')"
                aria-pressed="{{ $activeTab === 'audit' ? 'true' : 'false' }}"
                class="-mb-px flex cursor-pointer items-center gap-2 border-b-2 border-transparent py-3 text-sm font-medium text-app-copy-muted hover:text-app-copy aria-pressed:border-teal-600 aria-pressed:text-teal-700 dark:aria-pressed:text-teal-300"
            >
                <flux:icon.document-text class="hidden size-4 sm:block" /> {{ __('Row Audit Logs & Validation') }}
                <span class="ml-1.5 rounded-full bg-slate-100 px-1.5 py-0.5 text-xs font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-400">
                    {{ $batch->importRows->count() }}
                </span>
            </button>
        </div>

        @if ($activeTab === 'approvals')
            @if ($needsReviewCount > 0 && $batch->status !== 'published')
                <div class="app-section border-brand-gold/40">
                    <p class="app-label text-brand-gold">{{ __('Needs attention') }}</p>
                    <p class="mt-2 font-semibold text-brand-navy dark:text-white">{{ __('State applicability requires manual review.') }}</p>
                    <p class="app-page-copy mt-1">
                        {{ __(':count holiday(s) still need state assignment. Tick the same state columns as the JPM PDF, or apply a preset to selected rows.', ['count' => $needsReviewCount]) }}
                    </p>
                    <div class="mt-4 flex flex-wrap items-center gap-2">
                        <flux:button
                            size="sm"
                            variant="filled"
                            wire:click="$set('statusFilter', 'needs_review')"
                            class="cursor-pointer"
                        >
                            {{ __('Show holidays needing states') }}
                        </flux:button>
                        @if ($federalMissingCount > 0)
                            <flux:button
                                size="sm"
                                variant="primary"
                                icon="map"
                                wire:click="applyAllStatesToFederalDrafts"
                                class="cursor-pointer"
                            >
                                {{ __('Apply all states to :count federal drafts', ['count' => $federalMissingCount]) }}
                            </flux:button>
                        @endif
                    </div>
                </div>
            @endif

            <div class="app-card overflow-hidden">
                <div class="flex flex-col gap-4 border-b border-app-outline p-4">
                    <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                        <div>
                            <h2 class="font-semibold tracking-tight">{{ __('Holiday approvals') }}</h2>
                            <p class="mt-1 text-xs text-app-copy-muted">
                                @if ($batch->status !== 'published'){{ __('Select holidays for bulk actions.') }}@endif
                                {{ __('Columns match the JPM PDF, left to right.') }}
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            @if ($batch->status !== 'published' && ! $isPdfExtractionPending)
                                <flux:button
                                    wire:click="openAddHolidayModal"
                                    variant="outline"
                                    icon="plus"
                                    class="cursor-pointer"
                                >
                                    {{ __('Add missing holiday') }}
                                </flux:button>
                            @endif
                            @if ($hasDraftHolidays && $batch->status !== 'published')
                                <flux:button
                                    wire:click="approveAll"
                                    variant="primary"
                                    color="green"
                                    icon="check"
                                    class="cursor-pointer"
                                >
                                    {{ __('Approve All Drafts') }}
                                </flux:button>
                            @endif
                        </div>
                    </div>

                    <div class="flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
                        <div class="flex flex-wrap items-center gap-1.5">
                            @foreach ([
                                'all' => __('All'),
                                'needs_review' => __('Needs states'),
                                'draft' => __('Draft'),
                                'confirmed' => __('Confirmed'),
                                'cancelled' => __('Rejected'),
                            ] as $filter => $label)
                                <button
                                    type="button"
                                    wire:click="$set('statusFilter', '{{ $filter }}')"
                                    aria-pressed="{{ $statusFilter === $filter ? 'true' : 'false' }}"
                                    class="cursor-pointer rounded-lg bg-app-surface-low px-3 py-2 text-xs font-medium transition-colors hover:bg-app-outline aria-pressed:bg-teal-700 aria-pressed:text-white"
                                >
                                    {{ $label }}
                                    <span class="ml-1 opacity-70">
                                        @if ($filter === 'all')
                                            {{ $batch->holidays->count() }}
                                        @elseif ($filter === 'needs_review')
                                            {{ $needsReviewCount }}
                                        @else
                                            {{ $batch->holidays->where('status', $filter === 'cancelled' ? 'cancelled' : $filter)->count() }}
                                        @endif
                                    </span>
                                </button>
                            @endforeach
                        </div>

                        <div class="w-full xl:max-w-xs">
                            <flux:input
                                wire:model.live.debounce.300ms="search"
                                icon="magnifying-glass"
                                :placeholder="__('Search name or date')"
                                :aria-label="__('Search name or date')"
                                size="sm"
                            />
                        </div>
                    </div>

                    @if ($batch->status !== 'published' && $selectedCount > 0)
                        <div class="flex flex-wrap items-center gap-2 rounded-lg border border-teal-500/25 bg-teal-500/5 px-3 py-2.5">
                            <p class="mr-1 text-sm font-semibold text-brand-navy dark:text-white">
                                {{ __(':count selected', ['count' => $selectedCount]) }}
                            </p>

                            <flux:button
                                size="sm"
                                variant="primary"
                                icon="map"
                                wire:click="openApplyStatesModal"
                                :disabled="$selectedCount === 0"
                                class="cursor-pointer"
                            >
                                {{ __('Set states') }}
                            </flux:button>
                            <flux:button
                                size="sm"
                                variant="filled"
                                wire:click="applyPresetToSelected('all')"
                                :disabled="$selectedCount === 0"
                                class="cursor-pointer"
                            >
                                {{ __('All states') }}
                            </flux:button>
                            <flux:button
                                size="sm"
                                variant="filled"
                                wire:click="applyPresetToSelected('peninsular')"
                                :disabled="$selectedCount === 0"
                                class="cursor-pointer"
                            >
                                {{ __('Peninsular') }}
                            </flux:button>
                            <flux:button
                                size="sm"
                                variant="filled"
                                wire:click="applyPresetToSelected('east_malaysia')"
                                :disabled="$selectedCount === 0"
                                class="cursor-pointer"
                            >
                                {{ __('East Malaysia') }}
                            </flux:button>
                            <flux:button
                                size="sm"
                                variant="primary"
                                icon="check"
                                wire:click="approveSelected"
                                color="green"
                                :disabled="$selectedCount === 0"
                                class="cursor-pointer"
                            >
                                {{ __('Approve selected') }}
                            </flux:button>
                            <flux:button
                                size="sm"
                                variant="danger"
                                icon="x-mark"
                                wire:click="rejectSelected"
                                :disabled="$selectedCount === 0"
                                class="cursor-pointer"
                            >
                                {{ __('Reject selected') }}
                            </flux:button>
                            <flux:button
                                size="sm"
                                variant="ghost"
                                wire:click="clearStatesForSelected"
                                :disabled="$selectedCount === 0"
                                class="cursor-pointer"
                            >
                                {{ __('Clear states') }}
                            </flux:button>
                            @if ($selectedCount > 0)
                                <button
                                    type="button"
                                    wire:click="$set('selectedHolidayIds', [])"
                                    class="cursor-pointer text-xs font-semibold text-app-copy-muted hover:text-app-copy"
                                >
                                    {{ __('Clear selection') }}
                                </button>
                            @endif
                        </div>
                    @endif

                    @error('selectedHolidayIds')
                        <p class="text-sm text-brand-red">{{ $message }}</p>
                    @enderror
                </div>

                <div class="max-h-[70dvh] overflow-auto">
                    <table class="app-table state-grid-table" aria-label="{{ __('Holiday approvals') }}">
                        <thead>
                            <tr>
                                @if ($batch->status !== 'published')
                                    <th class="state-grid-sticky left-0 w-10">
                                        <flux:checkbox
                                            :checked="$allVisibleSelected"
                                            :aria-label="__('Select all visible holidays')"
                                            wire:click="toggleSelectAll"
                                            :disabled="$selectableIds === []"
                                            class="cursor-pointer"
                                        />
                                    </th>
                                @endif
                                <th class="state-grid-sticky {{ $batch->status !== 'published' ? 'left-10' : 'left-0' }} min-w-56">
                                    <span>{{ __('Holiday') }}</span>
                                </th>
                                @foreach ($pdfColumns as $code => $label)
                                    <th class="state-grid-col" title="{{ $code }} · {{ $stateOptions[$code] }}">
                                        <span class="sr-only">{{ $label }}</span>
                                        <span class="text-[11px] font-semibold">{{ $code }}</span>
                                    </th>
                                @endforeach
                                <th>{{ __('Status') }}</th>
                                <th class="text-end">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($filteredHolidays as $holiday)
                                @php
                                    $stateCodes = $holiday->stateCodes();
                                    $isSelectable = $holiday->status !== 'published' && $batch->status !== 'published';
                                    $canEditStates = $holiday->status === 'draft' && $batch->status !== 'published';
                                    $marker = \App\Support\MalayCalendar::marker($holiday->scope);
                                @endphp
                                <tr wire:key="holiday-row-{{ $holiday->id }}" aria-selected="{{ in_array($holiday->id, $selectedIds, true) ? 'true' : 'false' }}">
                                    @if ($batch->status !== 'published')
                                        <td class="state-grid-sticky left-0 w-10">
                                            @if ($isSelectable)
                                                <flux:checkbox
                                                    wire:model.live="selectedHolidayIds"
                                                    :aria-label="__('Select :name', ['name' => $holiday->name])"
                                                    value="{{ $holiday->id }}"
                                                    class="cursor-pointer"
                                                />
                                            @endif
                                        </td>
                                    @endif
                                    <td class="state-grid-sticky {{ $batch->status !== 'published' ? 'left-10' : 'left-0' }} min-w-56 max-w-sm wrap-anywhere">
                                        <p class="font-medium text-brand-navy dark:text-white">
                                            {{ $holiday->name }}@if ($holiday->is_subject_to_change)*@endif
                                        </p>
                                        <p class="mt-0.5 text-sm text-brand-navy dark:text-slate-100">
                                            <span class="font-semibold">{{ \App\Support\MalayCalendar::dateLabel($holiday->date) }}</span>
                                            <span class="text-app-copy-muted"> · {{ \App\Support\MalayCalendar::dayName($holiday->date) }}</span>
                                        </p>
                                        <div class="mt-1 flex flex-wrap items-center gap-1">
                                            <span class="text-xs font-medium text-app-copy-muted">{{ ucfirst($holiday->scope) }} ({{ $marker }})</span>
                                            @if ($holiday->is_subject_to_change)
                                                <span class="app-badge app-badge-gold">{{ __('Subject to change') }}</span>
                                            @endif
                                            @if ($stateCodes === [])
                                                <span class="app-badge app-badge-gold">{{ __('Needs review') }}</span>
                                            @endif
                                        </div>
                                        @error("holiday-{$holiday->id}")
                                            <p class="mt-1 text-sm text-brand-red">{{ $message }}</p>
                                        @enderror
                                    </td>
                                    @foreach ($pdfColumns as $code => $label)
                                        @php
                                            $isOn = in_array($code, $stateCodes, true);
                                        @endphp
                                        <td class="state-grid-col" wire:key="holiday-{{ $holiday->id }}-state-{{ $code }}">
                                            @if ($canEditStates)
                                                <button
                                                    type="button"
                                                    wire:click="toggleState({{ $holiday->id }}, '{{ $code }}')"
                                                    wire:loading.class="opacity-50"
                                                    wire:target="toggleState({{ $holiday->id }}, '{{ $code }}')"
                                                    class="state-grid-cell state-grid-cell-button {{ $isOn ? 'state-grid-cell-on' : '' }}"
                                                    title="{{ $isOn ? __('Remove :state', ['state' => $label]) : __('Add :state', ['state' => $label]) }}"
                                                    aria-pressed="{{ $isOn ? 'true' : 'false' }}"
                                                    aria-label="{{ __(':state for :name', ['state' => $label, 'name' => $holiday->name]) }}"
                                                >
                                                    {{ $isOn ? '✓' : '' }}
                                                </button>
                                            @else
                                                <div class="state-grid-cell {{ $isOn ? 'state-grid-cell-on' : '' }}" title="{{ $label }}">
                                                    {{ $isOn ? '✓' : '' }}
                                                </div>
                                            @endif
                                        </td>
                                    @endforeach
                                    <td>
                                        <x-admin.status :value="$holiday->status" />
                                    </td>
                                    <td>
                                        <div class="flex items-center justify-end gap-1.5">
                                            @if ($batch->status !== 'published')
                                                @if (in_array($holiday->status, ['draft', 'cancelled']))
                                                    <flux:button size="sm" variant="primary" color="green" icon="check-circle" wire:click="approveHoliday({{ $holiday->id }})">{{ __('Approve') }}</flux:button>
                                                @endif
                                                @if (in_array($holiday->status, ['draft', 'confirmed']))
                                                    <flux:button size="sm" variant="danger" icon="x-circle" wire:click="rejectHoliday({{ $holiday->id }})">{{ __('Reject') }}</flux:button>
                                                @endif
                                            @endif
                                            <flux:button size="sm" icon="pencil" :aria-label="__('Edit :name', ['name' => $holiday->name])" wire:click="editHoliday({{ $holiday->id }})" />
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ ($batch->status !== 'published' ? 4 : 3) + count($pdfColumns) }}" class="py-8 text-center text-app-copy-muted">
                                        {{ __('No holidays match this filter.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        @if ($activeTab === 'audit')
            <div class="app-card overflow-x-auto">
                <table class="app-table min-w-[46rem]" aria-label="{{ __('Row Audit Logs & Validation') }}">
                    <thead>
                        <tr>
                            <th>{{ __('Row') }}</th>
                            <th>{{ __('Status') }}</th>
                            <th>{{ __('Date') }}</th>
                            <th>{{ __('State') }}</th>
                            <th>{{ __('Name') }}</th>
                            <th>{{ __('Notes') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($batch->importRows as $row)
                            @php
                                $payload = $row->normalized_payload ?? [];
                            @endphp
                            <tr wire:key="audit-row-{{ $row->id }}">
                                <td class="text-app-copy-muted tabular-nums">#{{ $row->row_number }}</td>
                                <td><x-admin.status :value="$row->status" /></td>
                                <td class="whitespace-nowrap tabular-nums">{{ $payload['date'] ?? '—' }}</td>
                                <td class="max-w-40 wrap-anywhere text-xs font-medium">{{ $payload['state_codes'] ?? '—' }}</td>
                                <td class="max-w-xs wrap-anywhere font-medium">{{ $payload['name'] ?? '—' }}</td>
                                <td class="max-w-sm wrap-anywhere">
                                    @if (empty($row->errors) && empty($row->warnings) && $row->confidence === null)
                                        <span class="text-app-copy-muted">—</span>
                                    @endif
                                    @foreach (($row->errors ?? []) as $error)
                                        <p class="text-brand-red">{{ $error }}</p>
                                    @endforeach
                                    @foreach (($row->warnings ?? []) as $warning)
                                        <p class="text-brand-gold">{{ $warning }}</p>
                                    @endforeach
                                    @if ($row->confidence !== null)
                                        <p class="font-mono text-xs text-app-muted">{{ __('Confidence') }}: {{ $row->confidence }}</p>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6">{{ __('No row audit entries yet.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    @if ($editingHoliday)
        <div wire:key="edit-holiday-{{ $editingHoliday->id }}">
            <x-admin.form-dialog name="edit-holiday" edit on-close="closeHolidayEditor"
                :title="__('Edit holiday')" :description="__('Saving confirms this holiday for publication.')"
                :action="route('admin.holidays.update', $editingHoliday)" :submit="__('Save and confirm')">
                <div class="col-span-full">
                    <flux:input name="name" :label="__('Holiday name')" :value="$editingHoliday->name" maxlength="255" required />
                </div>
                <flux:input name="date" type="date" :label="__('Date')" :value="$editingHoliday->date->toDateString()" required />
                <flux:input name="year" type="number" :label="__('Year')" :value="$editingHoliday->year" min="2000" max="2100" required />
                <flux:select name="scope" :label="__('Scope')" required>
                    @foreach (['federal', 'state', 'federal_and_state', 'custom'] as $scope)
                        <option value="{{ $scope }}" @selected($editingHoliday->scope === $scope)>{{ str($scope)->replace('_', ' ')->ucfirst() }}</option>
                    @endforeach
                </flux:select>
                <flux:select name="type" :label="__('Type')" required>
                    @foreach (['federal', 'state', 'replacement', 'additional', 'custom'] as $type)
                        <option value="{{ $type }}" @selected($editingHoliday->type === $type)>{{ ucfirst($type) }}</option>
                    @endforeach
                </flux:select>
                <fieldset class="col-span-full border-t border-app-outline pt-3" x-data="{ states: @js($editingHoliday->stateCodes()) }">
                    <legend class="float-start mb-3 flex w-full items-center gap-2 text-sm font-semibold">
                        <flux:icon.map class="size-4 text-teal-700 dark:text-teal-300" /> {{ __('Applicable states') }}
                        <span class="rounded-md bg-app-surface-low px-2 py-0.5 text-xs tabular-nums" x-text="states.length"></span>
                    </legend>
                    <div class="clear-both grid grid-cols-2 gap-2 sm:grid-cols-3">
                        @foreach ($pdfColumns as $code => $label)
                            <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-app-outline p-2 text-xs font-medium has-checked:border-teal-600/60 has-checked:bg-teal-500/10 has-checked:text-teal-800 dark:has-checked:text-teal-200">
                                <input type="checkbox" name="state_codes[]" value="{{ $code }}" x-model="states" class="size-4 shrink-0 accent-teal-700" />
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                <div class="col-span-full space-y-4">
                    <flux:checkbox name="is_subject_to_change" value="1" :checked="$editingHoliday->is_subject_to_change" :label="__('Subject to change')" />
                    <flux:textarea name="source_note" :label="__('Source note (optional)')" rows="2" maxlength="5000">{{ $editingHoliday->source_note }}</flux:textarea>
                </div>
            </x-admin.form-dialog>
        </div>
    @endif

    <flux:modal wire:model="showApplyStatesModal" class="max-w-2xl">
        <div class="space-y-5">
            <div>
                <flux:heading size="lg">{{ __('Set states') }}</flux:heading>
                <flux:subheading>
                    {{ __('Apply the same state selection to :count selected holiday(s).', ['count' => count($stateTargetIds)]) }}
                </flux:subheading>
            </div>

            <div class="flex flex-wrap gap-2">
                @foreach ($statePresets as $presetKey => $preset)
                    <flux:button
                        size="sm"
                        variant="filled"
                        wire:click="selectPresetInModal('{{ $presetKey }}')"
                        class="cursor-pointer"
                    >
                        {{ __($preset['label']) }}
                    </flux:button>
                @endforeach
                <flux:button
                    size="sm"
                    variant="ghost"
                    wire:click="$set('bulkStateCodes', [])"
                    class="cursor-pointer"
                >
                    {{ __('Clear') }}
                </flux:button>
            </div>

            <div class="overflow-x-auto rounded-lg border border-app-outline p-3">
                <p class="mb-3 text-xs font-semibold tracking-wide text-app-copy-muted uppercase">{{ __('Same column order as the JPM PDF') }}</p>
                <div class="flex min-w-max gap-1">
                    @foreach ($pdfColumns as $code => $label)
                        <label class="flex w-8 cursor-pointer flex-col items-center gap-1.5" title="{{ $code }} · {{ $stateOptions[$code] }}">
                            <span class="state-grid-heading">{{ $label }}</span>
                            <flux:checkbox
                                wire:model="bulkStateCodes"
                                value="{{ $code }}"
                                class="cursor-pointer"
                            />
                            <span class="text-[9px] font-bold tracking-wider text-brand-navy dark:text-slate-300">{{ $code }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            @error('bulkStateCodes')
                <p class="text-sm text-brand-red">{{ $message }}</p>
            @enderror

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="filled" class="cursor-pointer">{{ __('Cancel') }}</flux:button>
                </flux:modal.close>
                <flux:button variant="primary" icon="check" wire:click="applyStates" class="cursor-pointer">
                    {{ __('Apply states') }}
                </flux:button>
            </div>
        </div>
    </flux:modal>

    <flux:modal wire:model="showAddHolidayModal" class="max-w-3xl">
        <form wire:submit="addMissingHoliday" class="space-y-5">
            <div>
                <flux:heading size="lg">{{ __('Add missing holiday') }}</flux:heading>
                <flux:subheading>
                    {{ __('Add a holiday the PDF extraction missed. It will join this batch as a draft for :year.', ['year' => $batch->year]) }}
                </flux:subheading>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <div class="md:col-span-2">
                    <flux:input wire:model="newHolidayName" :label="__('Name')" required />
                    @error('newHolidayName')
                        <p class="mt-1 text-sm text-brand-red">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <flux:input
                        wire:model="newHolidayDate"
                        type="date"
                        :label="__('Date')"
                        min="{{ $batch->year }}-01-01"
                        max="{{ $batch->year }}-12-31"
                        required
                    />
                    @error('newHolidayDate')
                        <p class="mt-1 text-sm text-brand-red">{{ $message }}</p>
                    @enderror
                </div>

                <flux:select wire:model="newHolidayScope" :label="__('Scope')" required>
                    @foreach (['federal', 'state', 'federal_and_state', 'custom'] as $scope)
                        <flux:select.option value="{{ $scope }}">{{ str_replace('_', ' ', $scope) }}</flux:select.option>
                    @endforeach
                </flux:select>

                <flux:select wire:model="newHolidayType" :label="__('Type')" required>
                    @foreach (['federal', 'state', 'replacement', 'additional', 'custom'] as $type)
                        <flux:select.option value="{{ $type }}">{{ $type }}</flux:select.option>
                    @endforeach
                </flux:select>

                <div class="md:col-span-2">
                    <flux:checkbox wire:model="newHolidayIsSubjectToChange" :label="__('Subject to change')" />
                </div>

                <div class="md:col-span-2">
                    <flux:textarea wire:model="newHolidaySourceNote" :label="__('Source note')" :placeholder="__('Optional. Defaults to a manual-addition note.')" rows="2" />
                </div>
            </div>

            <div class="overflow-x-auto rounded-lg border border-app-outline p-3">
                <p class="mb-3 text-xs font-semibold tracking-wide text-app-copy-muted uppercase">{{ __('States (optional — same order as the JPM PDF)') }}</p>
                <div class="flex min-w-max gap-1">
                    @foreach ($pdfColumns as $code => $label)
                        <label class="flex w-8 cursor-pointer flex-col items-center gap-1.5" title="{{ $code }} · {{ $stateOptions[$code] }}">
                            <span class="state-grid-heading">{{ $label }}</span>
                            <flux:checkbox
                                wire:model="newHolidayStateCodes"
                                value="{{ $code }}"
                                class="cursor-pointer"
                            />
                            <span class="text-[9px] font-bold tracking-wider text-brand-navy dark:text-slate-300">{{ $code }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button type="button" variant="filled" class="cursor-pointer">{{ __('Cancel') }}</flux:button>
                </flux:modal.close>
                <flux:button type="submit" variant="primary" icon="plus" class="cursor-pointer">
                    {{ __('Add holiday') }}
                </flux:button>
            </div>
        </form>
    </flux:modal>
</div>
