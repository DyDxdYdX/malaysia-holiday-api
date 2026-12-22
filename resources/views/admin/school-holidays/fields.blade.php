@php
    $selectedStates = old('_token') ? old('state_codes', []) : $schoolHoliday->state_codes;
@endphp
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
<flux:textarea rows="2" class="app-form-field-full" name="source_note" :label="__('Source note')">{{ old('source_note', $schoolHoliday->source_note) }}</flux:textarea>
