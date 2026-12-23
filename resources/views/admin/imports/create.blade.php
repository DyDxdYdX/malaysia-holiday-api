<x-layouts::app :title="__('Import holidays')">
    <div class="app-card mx-auto max-w-xl overflow-hidden">
        @include('admin.imports.form', ['modal' => false])
    </div>
</x-layouts::app>
