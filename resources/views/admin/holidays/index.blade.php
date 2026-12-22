<x-layouts::app :title="__('Holiday Management')">
    <div class="admin-page">
        <div class="admin-header">
            <div>
                <h1 class="app-page-title">{{ __('Holiday Management') }}</h1>
                <p class="app-page-copy mt-1">{{ __('Search and filter holiday records, then create overrides when corrections are needed.') }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <flux:button :href="route('admin.holidays.calendar')" variant="ghost" icon="calendar" wire:navigate>{{ __('Calendar View') }}</flux:button>
                <flux:button :href="route('admin.holidays.create')" variant="primary" icon="plus" x-data x-on:click.prevent="$dispatch('manual-holiday')" aria-haspopup="dialog">{{ __('Add Manual Holiday') }}</flux:button>
            </div>
        </div>

        <livewire:admin.holiday-index />
    </div>
    <x-holiday-dialog />
    <x-holiday-dialog override />
</x-layouts::app>
