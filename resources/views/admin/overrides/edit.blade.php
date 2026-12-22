<x-layouts::app :title="__('Edit Override')">
    <div class="admin-page">
        <div class="admin-header">
            <div>
                <h1 class="app-page-title">{{ __('Edit Override') }}</h1>
                <p class="app-page-copy mt-1">{{ __('Update correction details for this override entry.') }}</p>
            </div>
        </div>

        <form class="app-form-shell" method="POST" action="{{ route('admin.overrides.update', $override) }}">
            @csrf
            @method('PUT')

            <div class="app-form-grid">
                @include('admin.overrides.fields')

                <div class="app-form-actions">
                    <flux:text>{{ __('Use precise reasons to keep the audit trail clear.') }}</flux:text>
                    <flux:button type="submit" variant="primary" icon="check">{{ __('Update override') }}</flux:button>
                </div>
            </div>
        </form>
    </div>
</x-layouts::app>
