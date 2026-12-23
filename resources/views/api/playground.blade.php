<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        @include('partials.head', [
            'title' => 'API Playground',
            'description' => 'Test Malaysia Holiday API endpoints directly in your browser with interactive request parameters and live JSON responses.',
            'canonical' => route('api.playground'),
            'ogType' => 'website',
        ])
    </head>
    <body class="brand-theme app-shell antialiased">
        @include('partials.public-header')

        <main>
            {{-- Hero --}}
            <section class="border-b border-app-outline bg-app-surface-card py-10 sm:py-14">
                <div class="app-container">
                    <p class="app-label text-brand-red">{{ __('API Playground') }}</p>
                    <h1 class="mt-3 text-3xl font-extrabold tracking-tight text-brand-navy sm:text-4xl dark:text-white">
                        {{ __('Try the API live.') }}
                    </h1>
                    <p class="mt-3 max-w-2xl text-base leading-relaxed text-app-copy-muted sm:text-lg">
                        {{ __('Select a public or school holiday endpoint, fill in the parameters, and hit Send to inspect a live JSON response. No API key required.') }}
                    </p>
                </div>
            </section>

            {{-- Playground --}}
            <section class="py-10 sm:py-14">
                <div class="app-container">
                    @livewire('api-playground')
                </div>
            </section>
        </main>

        @include('partials.public-footer')

        @fluxScripts
    </body>
</html>
