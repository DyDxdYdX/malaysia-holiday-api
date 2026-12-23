<x-layouts::app :title="__('Import Sources')">
    @error('file')<flux:callout variant="danger" class="mb-4" :heading="$message" />@enderror
    <livewire:admin.source-index />
</x-layouts::app>
