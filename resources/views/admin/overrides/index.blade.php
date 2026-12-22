<x-layouts::app :title="__('Holiday Overrides')">
    <livewire:admin.override-index />
    <x-holiday-dialog override :holidays="$holidays" />
</x-layouts::app>
