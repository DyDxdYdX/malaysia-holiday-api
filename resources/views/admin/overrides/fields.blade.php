<flux:select class="app-form-field-full" name="holiday_id" :label="__('Published holiday')">
    <flux:select.option value="">{{ __('None') }}</flux:select.option>
    @foreach ($holidays as $holiday)
        <flux:select.option
            value="{{ $holiday->id }}"
            :selected="(string) old('holiday_id', $override->holiday_id) === (string) $holiday->id"
        >
            {{ $holiday->date->toDateString() }} · {{ implode(', ', $holiday->stateCodes()) }} · {{ $holiday->name }}
        </flux:select.option>
    @endforeach
</flux:select>
<flux:input name="year" type="number" min="2000" max="2100" :label="__('Year')" :value="old('year', $override->year)" required />
<flux:input name="date" type="date" :label="__('Date')" :value="old('date', $override->date->toDateString())" required />
<flux:select name="state_code" :label="__('State')" required>
    @foreach ($stateOptions as $stateCode => $stateName)
        <flux:select.option
            value="{{ $stateCode }}"
            :selected="old('state_code', $override->state_code) === $stateCode"
        >
            {{ $stateCode }} · {{ $stateName }}
        </flux:select.option>
    @endforeach
</flux:select>
<flux:select name="action" :label="__('Action')" required>
    @foreach (['add', 'remove', 'replace', 'rename', 'mark_subject_to_change'] as $action)
        <flux:select.option value="{{ $action }}" :selected="old('action', $override->action) === $action">{{ str($action)->replace('_', ' ')->ucfirst() }}</flux:select.option>
    @endforeach
</flux:select>
<flux:input class="app-form-field-full" name="name" :label="__('Name')" :value="old('name', $override->name)" required />
<flux:textarea rows="2" class="app-form-field-full" name="reason" :label="__('Reason')" required>{{ old('reason', $override->reason) }}</flux:textarea>
<flux:input class="app-form-field-full" name="source_url" type="url" :label="__('Source URL')" :value="old('source_url', $override->source_url)" />
