@props(['value', 'seconds' => false])
@if ($value)
    @php($date = \Illuminate\Support\Carbon::parse($value)->timezone('Asia/Kuala_Lumpur'))
    <time datetime="{{ $date->toIso8601String() }}" class="whitespace-nowrap tabular-nums">
        {{ $date->format('j M Y') }}
        <span class="mt-0.5 block text-xs text-app-copy-muted">{{ $date->format($seconds ? 'g:i:s A' : 'g:i A') }}</span>
    </time>
@else
    —
@endif
