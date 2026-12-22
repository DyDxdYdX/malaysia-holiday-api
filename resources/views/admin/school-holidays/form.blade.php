@php
    $title = $schoolHoliday->exists ? __('Edit School Holiday') : __('Add School Holiday');
    $selectedStates = old('_token') ? old('state_codes', []) : $schoolHoliday->state_codes;
@endphp

<x-layouts::app :title="$title">
    <div class="admin-page">
        <div class="admin-header">
            <div>
                <p class="app-label text-brand-red">{{ __('KPM Academic Calendar') }}</p>
                <h1 class="app-page-title mt-2">{{ $title }}</h1>
                <p class="app-page-copy mt-2">{{ __('Use the dates from the official KPM calendar. Add one record per group and date range.') }}</p>
            </div>
        </div>

        <form class="app-form-shell" method="POST" action="{{ $schoolHoliday->exists ? route('admin.school-holidays.update', $schoolHoliday) : route('admin.school-holidays.store') }}">
            @csrf
            @if ($schoolHoliday->exists)
                @method('PUT')
            @endif

            <div class="app-form-grid">
                <flux:input class="app-form-field-full" name="name" :label="__('Name')" :value="old('name', $schoolHoliday->name)" required />
                <flux:input name="start_date" type="date" :label="__('Start date')" :value="old('start_date', $schoolHoliday->start_date?->toDateString())" required />
                <flux:input name="end_date" type="date" :label="__('End date')" :value="old('end_date', $schoolHoliday->end_date?->toDateString())" required />
                <flux:input name="year" type="number" min="2000" max="2100" :label="__('Academic year')" :value="old('year', $schoolHoliday->year)" required />

                <flux:select name="type" :label="__('Type')" required>
                    @foreach (['term_break' => __('Term break'), 'festival' => __('Festival')] as $type => $label)
                        <flux:select.option value="{{ $type }}" :selected="old('type', $schoolHoliday->type) === $type">{{ $label }}</flux:select.option>
                    @endforeach
                </flux:select>

                <flux:select name="school_group" :label="__('Group')" required>
                    @foreach ($schoolGroups as $group => $codes)
                        <flux:select.option value="{{ $group }}" :selected="old('school_group', $schoolHoliday->school_group) === $group">{{ __('Kumpulan :group', ['group' => $group]) }}</flux:select.option>
                    @endforeach
                </flux:select>

                <flux:select name="status" :label="__('Status')" required>
                    @foreach (\App\Models\SchoolHoliday::STATUSES as $status)
                        <flux:select.option value="{{ $status }}" :selected="old('status', $schoolHoliday->status) === $status">{{ ucfirst($status) }}</flux:select.option>
                    @endforeach
                </flux:select>

                <fieldset class="app-form-field-full">
                    <legend class="text-sm font-semibold text-app-copy">{{ __('States') }}</legend>
                    <p class="mb-3 mt-1 text-sm text-app-copy-muted">{{ __('Leave all unticked to apply to every state in the group. Kumpulan A is :states; Kumpulan B is the rest.', ['states' => implode(', ', $schoolGroups['A'])]) }}</p>
                    <div class="grid gap-2 sm:grid-cols-2">
                        @foreach ($stateOptions as $stateCode => $stateName)
                            <flux:field variant="inline">
                                <flux:checkbox name="state_codes[]" value="{{ $stateCode }}" :checked="in_array($stateCode, $selectedStates, true)" />
                                <flux:label>{{ $stateCode }} · {{ $stateName }}</flux:label>
                            </flux:field>
                        @endforeach
                    </div>
                    @error('state_codes.*')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </fieldset>

                <flux:input class="app-form-field-full" name="source_url" type="url" :label="__('Source URL')" :value="old('source_url', $schoolHoliday->source_url)" />
                <flux:textarea class="app-form-field-full" name="source_note" :label="__('Source note')">{{ old('source_note', $schoolHoliday->source_note) }}</flux:textarea>

                <div class="app-form-actions">
                    <flux:text>{{ __('Drafts stay hidden from the API until published.') }}</flux:text>
                    <flux:button type="submit" variant="primary" icon="check">{{ __('Save school holiday') }}</flux:button>
                </div>
            </div>
        </form>
    </div>
</x-layouts::app>
