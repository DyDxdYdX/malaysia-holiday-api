@props(['record', 'resource'])
<div class="flex justify-end gap-2">
    <flux:button size="sm" icon="pencil" wire:click="edit({{ $record->id }})" :aria-label="__('Edit :name', ['name' => $record->name])">{{ __('Edit') }}</flux:button>
    <flux:modal.trigger :name="'delete-'.$record->id">
        <flux:button size="sm" variant="danger" icon="trash" :aria-label="__('Delete :name', ['name' => $record->name])">{{ __('Delete') }}</flux:button>
    </flux:modal.trigger>
</div>
<flux:modal :name="'delete-'.$record->id" class="w-full max-w-md whitespace-normal text-start">
    <h2 class="pe-6 text-lg font-semibold">{{ $resource === 'overrides' ? __('Delete override?') : __('Delete school holiday?') }}</h2>
    <p class="mt-3 font-medium wrap-anywhere">{{ $record->name }} · {{ $record->year }}</p>
    <p class="mt-1 text-sm text-app-copy-muted">{{ $resource === 'overrides' ? __('Deleting this entry will not reverse changes already applied to the holiday.') : __('This removes the break from the calendar and API. This cannot be undone.') }}</p>
    <form method="POST" action="{{ route('admin.'.$resource.'.destroy', $record) }}" class="mt-5 flex justify-end gap-2 border-t border-app-outline pt-4">
        @csrf
        @method('DELETE')
        <flux:modal.close><flux:button type="button">{{ __('Cancel') }}</flux:button></flux:modal.close>
        <flux:button type="submit" variant="danger">{{ __('Delete') }}</flux:button>
    </form>
</flux:modal>
