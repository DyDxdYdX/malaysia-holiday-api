<x-layouts::app :title="$source->source_name">
    <div class="app-card mx-auto max-w-xl overflow-hidden">
        @include('admin.sources.details', ['modal' => false])
    </div>
</x-layouts::app>
