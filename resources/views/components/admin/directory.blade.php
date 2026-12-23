@props(['title', 'description', 'records', 'columns', 'placeholder', 'searchLabel' => __('Search')])
<div class="admin-page @container">
    <div class="admin-header">
        <div>
            <h1 class="app-page-title">{{ $title }}</h1>
            <p class="app-page-copy mt-1">{{ $description }}</p>
        </div>
        @isset($actions)<div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>@endisset
    </div>
    @if (session('status'))
        <div class="app-card p-4 text-sm" role="status">{{ session('status') }}</div>
    @endif
    <div class="flex flex-wrap items-end gap-3">
        <div class="min-w-0 flex-[2_1_15rem]">
            <flux:input wire:model.live.debounce.350ms="search" :label="$searchLabel" :placeholder="$placeholder" />
        </div>
        {{ $filters }}
        @if ($this->hasFilters())
            <flux:button wire:click="clearFilters" variant="ghost" icon="x-mark">{{ __('Reset') }}</flux:button>
        @endif
    </div>
    <div class="app-card overflow-x-auto">
        <table class="app-table" aria-label="{{ $title }}">
            <thead><tr>
                @foreach ($columns as $column)
                    <th scope="col" @class(['whitespace-nowrap', 'text-end' => $loop->last])>{{ is_string($label = __($column)) ? $label : $column }}</th>
                @endforeach
            </tr></thead>
            <tbody>
                {{ $slot }}
                @if ($records->isEmpty())
                    <tr><td colspan="{{ count($columns) }}" class="py-10 text-center text-app-copy-muted">{{ $this->hasFilters() ? __('No records match these filters.') : __('No records yet.') }}</td></tr>
                @endif
            </tbody>
        </table>
    </div>
    {{ $records->links() }}
    {{ $dialogs ?? '' }}
</div>
