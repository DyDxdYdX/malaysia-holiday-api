<flux:input name="year" type="number" min="2000" max="2100" :label="__('Year')" required />
<flux:input name="source_name" :label="__('Source name')" required />

<flux:select name="source_type" :label="__('Source type')" required>
    @foreach (\App\Models\HolidaySource::TYPES as $value => $label)
        <flux:select.option value="{{ $value }}">
            {{ $label }}
        </flux:select.option>
    @endforeach
</flux:select>
<flux:input name="source_url" type="url" :label="__('Source URL')" />
<flux:input class="app-form-field-full" name="file" type="file" accept=".csv,.txt,.pdf" :label="__('File')" />
<flux:textarea rows="2" class="app-form-field-full" name="notes" :label="__('Notes')" />
