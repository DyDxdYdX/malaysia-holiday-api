@php
    $navItems = [
        ['label' => __('Home'), 'href' => route('home'), 'active' => request()->routeIs('home')],
        ['label' => __('Calendar'), 'href' => route('holidays.calendar'), 'active' => request()->routeIs('holidays.calendar')],
        ['label' => __('API Docs'), 'href' => route('api.docs'), 'active' => request()->routeIs('api.docs')],
        ['label' => __('Playground'), 'href' => route('api.playground'), 'active' => request()->routeIs('api.playground')],
    ];
@endphp

<header
    x-data="{ mobileOpen: false }"
    x-on:keydown.escape.window="mobileOpen = false"
    class="sticky top-0 z-40 border-b border-app-outline bg-app-surface-card/85 backdrop-blur-xl"
>
    <div class="app-container flex h-16 items-center justify-between gap-4">
        {{-- Brand --}}
        <a href="{{ route('home') }}" class="group flex min-w-0 items-center gap-3 font-extrabold tracking-tight text-brand-navy dark:text-white">
            <span class="flex size-9 shrink-0 items-center justify-center rounded-xl border border-app-outline bg-white shadow-xs transition-transform group-hover:scale-105">
                <img src="{{ asset('logo.png') }}" class="size-6" alt="{{ config('app.name', 'Malaysia Holiday API') }}" />
            </span>
            <span class="truncate text-base sm:text-lg">{{ config('app.name', 'Malaysia Holiday API') }}</span>
            <span class="hidden rounded-full bg-brand-red/10 px-2 py-0.5 font-mono text-[10px] font-bold text-brand-red sm:inline-flex dark:bg-brand-red/20 dark:text-brand-red-bright">v1</span>
        </a>

        {{-- Desktop Navigation --}}
        <nav aria-label="{{ __('Primary navigation') }}" class="hidden items-center gap-1 rounded-full border border-app-outline bg-app-surface-low/70 p-1 md:flex">
            @foreach ($navItems as $item)
                <a
                    href="{{ $item['href'] }}"
                    @if ($item['active']) aria-current="page" @endif
                    class="rounded-full px-4 py-1.5 text-sm font-semibold transition-colors {{ $item['active']
                        ? 'bg-app-surface-card text-brand-red shadow-xs dark:text-brand-red-bright'
                        : 'text-app-copy-muted hover:text-brand-navy dark:hover:text-white' }}"
                >
                    {{ $item['label'] }}
                </a>
            @endforeach
        </nav>

        {{-- Right Actions --}}
        <div class="flex items-center gap-2 sm:gap-3">
            {{-- Appearance Switcher --}}
            <flux:dropdown align="end">
                <flux:button variant="ghost" size="sm" :aria-label="__('Appearance')" class="size-9! rounded-lg!">
                    <flux:icon.sun x-cloak x-show="$flux.appearance === 'light'" class="size-4.5" />
                    <flux:icon.moon x-cloak x-show="$flux.appearance === 'dark'" class="size-4.5" />
                    <flux:icon.computer-desktop x-cloak x-show="$flux.appearance === 'system'" class="size-4.5" />
                </flux:button>
                <flux:menu class="w-44 rounded-xl! p-1.5!">
                    <p class="px-3 py-1.5 text-xs font-medium text-app-copy-muted">{{ __('Appearance') }}</p>
                    <flux:menu.radio.group x-model="$flux.appearance">
                        @foreach (['light' => 'sun', 'dark' => 'moon', 'system' => 'computer-desktop'] as $mode => $icon)
                            <flux:menu.radio :value="$mode" class="gap-2 rounded-lg! px-3! py-2!">
                                <flux:icon :name="$icon" class="size-4" />{{ __(ucfirst($mode)) }}
                            </flux:menu.radio>
                        @endforeach
                    </flux:menu.radio.group>
                </flux:menu>
            </flux:dropdown>

            {{-- Primary CTA (login route stays hidden for guests) --}}
            <div class="hidden sm:block">
                @auth
                    <flux:button :href="route('dashboard')" variant="primary" size="sm" wire:navigate>
                        {{ __('Dashboard') }}
                    </flux:button>
                @else
                    @if (request()->routeIs('api.docs'))
                        <flux:button :href="route('api.playground')" variant="primary" size="sm">
                            {{ __('Try Playground') }}
                        </flux:button>
                    @else
                        <flux:button :href="route('api.docs')" variant="primary" size="sm">
                            {{ __('API Docs') }}
                        </flux:button>
                    @endif
                @endauth
            </div>

            {{-- Mobile Menu Toggle --}}
            <button
                type="button"
                x-on:click="mobileOpen = !mobileOpen"
                x-bind:aria-expanded="mobileOpen"
                aria-controls="public-mobile-nav"
                aria-label="{{ __('Toggle navigation menu') }}"
                class="inline-flex size-9 items-center justify-center rounded-lg border border-app-outline text-app-copy-muted transition-colors hover:bg-app-surface-low hover:text-app-copy md:hidden"
            >
                <flux:icon.bars-3 x-show="!mobileOpen" class="size-5" />
                <flux:icon.x-mark x-cloak x-show="mobileOpen" class="size-5" />
            </button>
        </div>
    </div>

    {{-- Mobile Navigation Drawer --}}
    <div
        id="public-mobile-nav"
        x-cloak
        x-show="mobileOpen"
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 -translate-y-1"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 -translate-y-1"
        class="border-t border-app-outline bg-app-surface-card md:hidden"
    >
        <nav aria-label="{{ __('Mobile navigation') }}" class="app-container flex flex-col gap-1 py-4">
            @foreach ($navItems as $item)
                <a
                    href="{{ $item['href'] }}"
                    x-on:click="mobileOpen = false"
                    @if ($item['active']) aria-current="page" @endif
                    class="rounded-lg px-3 py-2.5 text-sm font-semibold transition-colors {{ $item['active']
                        ? 'bg-brand-red/10 text-brand-red dark:bg-brand-red/20 dark:text-brand-red-bright'
                        : 'text-app-copy-muted hover:bg-app-surface-low hover:text-app-copy' }}"
                >
                    {{ $item['label'] }}
                </a>
            @endforeach

            @auth
                <div class="mt-2 border-t border-app-outline pt-3">
                    <flux:button :href="route('dashboard')" variant="primary" class="w-full" wire:navigate>
                        {{ __('Go to Dashboard') }}
                    </flux:button>
                </div>
            @endauth
        </nav>
    </div>
</header>
