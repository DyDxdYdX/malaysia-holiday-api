@if ($isAdminView)
    <x-layouts::app :title="$title">
        @include('admin.holidays.calendar')
    </x-layouts::app>
@else
    <!DOCTYPE html>
    <html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
        <head>
            @include('partials.head', [
                'title' => $title,
                'description' => $subtitle ?? 'Browse published holidays in Malaysia.',
                'canonical' => route('holidays.calendar', array_filter(['year' => $filters['year'] ?? null, 'state_code' => $filters['state_code'] ?? null])),
                'ogType' => 'website',
            ])
        </head>
        <body class="brand-theme app-shell antialiased">
            @include('partials.public-header')

            {{-- Main Layout Container --}}
            <main class="app-container py-8 lg:py-12">
                @include('holidays.partials.calendar-content')
            </main>

            @include('partials.public-footer')

            @persist('toast')
                <flux:toast.group>
                    <flux:toast />
                </flux:toast.group>
            @endpersist

            @fluxScripts
        </body>
    </html>
@endif
