@php
    $title = $schoolHoliday->exists ? __('Edit School Holiday') : __('Add School Holiday');
@endphp

<x-layouts::app :title="$title">
    <div class="admin-page">
        <div class="admin-header">
            <div>
                <h1 class="app-page-title">{{ $title }}</h1>
                <p class="app-page-copy mt-1">{{ __('Use the dates from the official KPM calendar. Add one record per group and date range.') }}</p>
            </div>
        </div>

        <form class="app-form-shell" method="POST" action="{{ $schoolHoliday->exists ? route('admin.school-holidays.update', $schoolHoliday) : route('admin.school-holidays.store') }}">
            @csrf
            @if ($schoolHoliday->exists)
                @method('PUT')
            @endif

            <div class="app-form-grid">
                @include('admin.school-holidays.fields')

                <div class="app-form-actions">
                    <flux:text>{{ __('Drafts stay hidden from the API until published.') }}</flux:text>
                    <flux:button type="submit" variant="primary" icon="check">{{ __('Save school holiday') }}</flux:button>
                </div>
            </div>
        </form>
    </div>
</x-layouts::app>
