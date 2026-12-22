<x-layouts::app :title="__('Upload Source')">
    <div class="admin-page">
        <div class="admin-header">
            <div>
                <h1 class="app-page-title">{{ __('Upload Source') }}</h1>
                <p class="app-page-copy mt-1">{{ __('Store source metadata, optional file path, and checksum for traceable imports.') }}</p>
            </div>
        </div>

        <form class="app-form-shell" method="POST" action="{{ route('admin.sources.store') }}" enctype="multipart/form-data">
            @csrf

            <div class="app-form-grid">
                @include('admin.sources.fields')

                <div class="app-form-actions">
                    <flux:text>{{ __('Attach a file for PDF extraction or keep metadata only for web references.') }}</flux:text>
                    <flux:button type="submit" variant="primary">{{ __('Store source') }}</flux:button>
                </div>
            </div>
        </form>
    </div>
</x-layouts::app>
