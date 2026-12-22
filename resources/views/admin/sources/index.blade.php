<x-layouts::app :title="__('Holiday Sources')">
    <div class="admin-page">
        <div class="admin-header">
            <div>
                <h1 class="app-page-title">{{ __('Import Sources') }} <span class="text-sm font-medium text-app-copy-muted">{{ number_format($sources->total()) }}</span></h1>
                <p class="app-page-copy mt-1">{{ __('Manage official source documents used for holiday imports.') }}</p>
            </div>
            <flux:button :href="route('admin.sources.create')" variant="primary" icon="document-arrow-up" wire:navigate>{{ __('Upload Source') }}</flux:button>
        </div>

        <div class="app-card overflow-x-auto">
            <table class="app-table">
                <thead>
                    <tr>
                        <th>{{ __('Year') }}</th>
                        <th>{{ __('Source') }}</th>
                        <th>{{ __('Type') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th>{{ __('Batches') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($sources as $source)
                        <tr>
                            <td>{{ $source->year }}</td>
                            <td><a class="admin-action-link" href="{{ route('admin.sources.show', $source) }}">{{ $source->source_name }}</a></td>
                            <td><span class="app-badge app-badge-navy">{{ $source->source_type }}</span></td>
                            <td><span class="app-badge {{ $source->status === 'active' ? 'app-badge-gold' : 'app-badge-red' }}">{{ $source->status }}</span></td>
                            <td>{{ $source->import_batches_count }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5">{{ __('No sources uploaded yet.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $sources->links() }}
    </div>
</x-layouts::app>
