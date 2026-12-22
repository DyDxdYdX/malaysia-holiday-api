@props(['value'])
@php
    [$color, $icon] = match ($value) {
        'published', 'active', 'add' => ['teal', 'check-circle'],
        'confirmed', 'approved' => ['sky', 'check'],
        'overridden', 'replace' => ['violet', 'arrow-path'],
        'cancelled', 'rejected', 'remove', 'failed' => ['rose', 'x-circle'],
        'draft', 'rename' => ['zinc', 'pencil'],
        'review_required', 'mark_subject_to_change' => ['amber', 'exclamation-triangle'],
        default => ['zinc', 'document'],
    };
@endphp
<flux:badge size="sm" :color="$color" :icon="$icon" class="whitespace-nowrap">{{ str($value)->replace('_', ' ')->ucfirst() }}</flux:badge>
