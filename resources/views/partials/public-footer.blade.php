<footer class="border-t border-app-outline bg-app-surface-card py-12 dark:bg-brand-navy">
    <div class="app-container">
        <div class="flex flex-col justify-between gap-8 md:flex-row md:items-center">
            <div class="space-y-2">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5 font-extrabold tracking-tight text-brand-navy dark:text-white">
                    <span class="flex size-8 items-center justify-center rounded-lg border border-app-outline bg-white shadow-xs">
                        <img src="{{ asset('logo.png') }}" class="size-5" alt="{{ config('app.name', 'Malaysia Holiday API') }}" />
                    </span>
                    <span>{{ config('app.name', 'Malaysia Holiday API') }}</span>
                </a>
                <p class="max-w-md text-sm text-app-copy-muted">
                    {{ __('Free, verified Malaysia public holiday and KPM school holiday data for developers.') }}
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-x-6 gap-y-3 text-sm font-semibold text-app-copy-muted">
                <a href="{{ route('api.docs') }}" class="transition-colors hover:text-brand-red">{{ __('API Docs') }}</a>
                <a href="{{ route('api.playground') }}" class="transition-colors hover:text-brand-red">{{ __('Playground') }}</a>
                <a href="{{ route('holidays.calendar') }}" class="transition-colors hover:text-brand-red">{{ __('Calendar') }}</a>
                <a href="https://forms.gle/WnNu5rCFkHi9JiNbA" target="_blank" rel="noopener noreferrer" class="transition-colors hover:text-brand-red">{{ __('Using the API? Tell us') }}</a>
                <a href="https://dydxsoft.my" target="_blank" rel="noopener noreferrer" class="transition-colors hover:text-brand-red">{{ __('DyDxSoft') }}</a>
                <a href="https://github.com/DyDxdYdX" target="_blank" rel="noopener noreferrer" class="transition-colors hover:text-brand-red">{{ __('GitHub') }}</a>
            </div>
        </div>

        <div class="mt-8 flex flex-col items-start justify-between gap-2 border-t border-app-outline/70 pt-6 text-xs text-app-copy-muted sm:flex-row sm:items-center">
            <p>&copy; {{ date('Y') }} {{ config('app.name', 'Malaysia Holiday API') }}. {{ __('All rights reserved.') }}</p>
            <p>{{ __('No API key required • 300 requests/min per IP') }}</p>
        </div>
    </div>
</footer>
