<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="office min-h-svh bg-zinc-50 text-app-copy antialiased dark:bg-zinc-900">
        @php
            $groups = [
                __('Overview') => [
                    [__('Dashboard'), 'squares-2x2', 'dashboard', 'dashboard'],
                    [__('Analytics'), 'chart-bar', 'admin.analytics', 'admin.analytics'],
                ],
                __('Holidays') => [
                    [__('Holiday Records'), 'clipboard-document-list', 'admin.holidays.index', ['admin.holidays.index', 'admin.holidays.create', 'admin.holidays.edit']],
                    [__('Holiday Calendar'), 'calendar-days', 'admin.holidays.calendar', 'admin.holidays.calendar'],
                    [__('School Holidays'), 'academic-cap', 'admin.school-holidays.index', 'admin.school-holidays.*'],
                    [__('Overrides'), 'adjustments-horizontal', 'admin.overrides.index', 'admin.overrides.*'],
                ],
                __('Data operations') => [
                    [__('Sources'), 'document-duplicate', 'admin.sources.index', 'admin.sources.*'],
                    [__('Import Batches'), 'archive-box', 'admin.batches.index', 'admin.batches.*'],
                    [__('Audit Logs'), 'clock', 'admin.audit-logs.index', 'admin.audit-logs.*'],
                ],
                __('Account') => [
                    [__('Settings'), 'cog-6-tooth', 'profile.edit', ['profile.*', 'security.*', 'appearance.*']],
                ],
            ];
        @endphp
        <flux:sidebar sticky collapsible class="gap-0! bg-zinc-50 pt-2! pb-3 max-lg:w-72 max-lg:max-w-[90vw] dark:bg-zinc-900">
            <div class="mb-2 flex min-h-14 shrink-0 items-center border-b border-app-outline px-2 in-data-flux-sidebar-collapsed-desktop:px-0">
                <a href="{{ route('dashboard') }}" wire:navigate class="flex min-w-0 items-center gap-2 in-data-flux-sidebar-collapsed-desktop:mx-auto" aria-label="{{ __('Malaysia Holiday API dashboard') }}">
                    <img src="{{ asset('logo.png') }}" alt="" class="size-7 shrink-0 dark:brightness-0 dark:invert" />
                    <span class="text-[15px] font-semibold tracking-tight in-data-flux-sidebar-collapsed-desktop:hidden">Malaysia Holiday API</span>
                </a>
                <flux:sidebar.collapse class="ms-auto lg:hidden" />
            </div>
            <nav aria-label="{{ __('Platform admin') }}" class="flex flex-1 flex-col gap-2">
                @foreach ($groups as $heading => $links)
                    <div x-data="{ open: true }" @class(['border-t border-app-outline pt-2' => ! $loop->first, 'mt-auto' => $loop->last])>
                        @if (! $loop->first && ! $loop->last)
                            <h2 class="in-data-flux-sidebar-collapsed-desktop:hidden">
                                <button type="button" x-on:click="open = !open" x-bind:aria-expanded="open" aria-controls="nav-{{ $loop->index }}" class="flex h-8 w-full cursor-pointer items-center gap-1.5 px-2.5 text-[13px] font-medium text-app-copy-muted hover:text-app-copy">
                                    {{ $heading }}
                                    <span x-bind:class="{ '-rotate-90': !open }"><flux:icon.chevron-down class="size-3" /></span>
                                </button>
                            </h2>
                        @endif
                        <div id="nav-{{ $loop->index }}" x-show="open" class="space-y-0.5 in-data-flux-sidebar-collapsed-desktop:block!">
                            @foreach ($links as [$label, $icon, $route, $match])
                                <a href="{{ route($route) }}" wire:navigate title="{{ $label }}" aria-label="{{ $label }}" @if (request()->routeIs($match)) aria-current="page" @endif
                                    class="group flex h-11 items-center gap-2.5 rounded-lg px-2.5 text-sm text-zinc-700 hover:bg-black/4 aria-[current=page]:bg-white aria-[current=page]:font-medium aria-[current=page]:text-zinc-950 aria-[current=page]:shadow-xs aria-[current=page]:ring-1 aria-[current=page]:ring-black/7 lg:h-9 dark:text-zinc-300 dark:hover:bg-white/5 dark:aria-[current=page]:bg-zinc-800 dark:aria-[current=page]:text-white dark:aria-[current=page]:ring-white/10 in-data-flux-sidebar-collapsed-desktop:justify-center in-data-flux-sidebar-collapsed-desktop:px-0">
                                    <flux:icon :name="$icon" class="size-[17px] text-zinc-500 group-aria-[current=page]:text-inherit dark:text-zinc-400" />
                                    <span class="in-data-flux-sidebar-collapsed-desktop:hidden">{{ $label }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </nav>
            <div class="mt-3">
                <x-desktop-user-menu />
            </div>
        </flux:sidebar>

        <flux:main class="min-w-0 overflow-x-clip bg-app-surface-card p-0! lg:my-2 lg:me-2 lg:rounded-xl lg:shadow-sm">
            <header class="flex min-h-14 items-center gap-2 border-b border-app-outline px-3 py-1.5 sm:gap-4 sm:px-6">
                <flux:sidebar.collapse class="-ms-1" />
                <nav aria-label="{{ __('Breadcrumb') }}" class="hidden min-w-0 items-center gap-3 border-s border-app-outline ps-5 text-sm md:flex">
                    <a href="{{ route('dashboard') }}" wire:navigate class="text-app-copy-muted hover:text-app-copy">{{ __('Admin') }}</a>
                    <flux:icon.chevron-right class="size-3.5 text-app-copy-muted" />
                    <span class="truncate" aria-current="page">{{ $title ?? __('Dashboard') }}</span>
                </nav>
                <div class="ms-auto flex items-center gap-2 sm:gap-3" x-data="{
                    query: '',
                    get matches() {
                        return [...this.$refs.results.querySelectorAll('a')].filter(link => link.dataset.label.toLowerCase().includes(this.query.trim().toLowerCase()));
                    },
                    move(step) {
                        const links = this.matches;
                        const index = links.indexOf(document.activeElement);
                        if (index + step < 0 && index !== -1) this.$refs.search.focus();
                        else links[index === -1 && step < 0 ? links.length - 1 : index + step]?.focus();
                    }
                }" x-on:keydown.window="if (($event.metaKey || $event.ctrlKey) && $event.key.toLowerCase() === 'k') { $event.preventDefault(); $flux.modal('pages').show(); $refs.search.focus() }">
                    <flux:modal.trigger name="pages">
                        <button type="button" aria-label="{{ __('Search pages') }}" aria-keyshortcuts="Control+k Meta+k" class="flex h-9 cursor-pointer items-center gap-2 rounded-lg border-app-outline px-2 text-sm text-app-copy-muted transition hover:bg-app-surface-low sm:w-64 sm:border sm:ps-3">
                            <flux:icon.magnifying-glass class="size-4" />
                            <span class="hidden sm:inline">{{ __('Search…') }}</span>
                            <span aria-hidden="true" class="ms-auto hidden gap-1 text-[11px] font-medium sm:flex [&>kbd]:min-w-5 [&>kbd]:rounded [&>kbd]:border [&>kbd]:border-app-outline [&>kbd]:bg-app-surface-low [&>kbd]:px-1 [&>kbd]:font-sans [&>kbd]:leading-5 [&>kbd]:shadow-2xs">
                                <kbd x-text="/Mac|iPhone|iPad/.test(navigator.platform) ? '⌘' : 'Ctrl'">Ctrl</kbd><kbd>K</kbd>
                            </span>
                        </button>
                    </flux:modal.trigger>
                    <flux:modal name="pages" :closable="false" class="w-[calc(100vw-2rem)] min-w-0! max-w-xl overflow-hidden bg-app-surface-card! p-0!" x-on:close="query = ''; $refs.results.scrollTop = 0">
                        <div class="flex max-h-[80dvh] flex-col" x-on:keydown.down.prevent="move(1)" x-on:keydown.up.prevent="move(-1)">
                            <div class="flex items-center gap-3 border-b border-app-outline px-4 py-3">
                                <flux:icon.magnifying-glass class="size-5 shrink-0 text-app-copy-muted" />
                                <input autofocus autocomplete="off" x-ref="search" x-model="query" x-on:keydown.enter.prevent="matches[0]?.click()" aria-label="{{ __('Search pages') }}" placeholder="{{ __('Search pages…') }}" class="min-w-0 flex-1 bg-transparent py-1.5 text-base outline-none" />
                                <flux:modal.close><flux:button size="sm" variant="ghost" :aria-label="__('Close search')"><kbd class="rounded border border-app-outline px-1.5 font-sans text-xs text-app-copy-muted">Esc</kbd></flux:button></flux:modal.close>
                            </div>
                            <div x-ref="results" class="min-h-0 overflow-y-auto overscroll-contain p-2">
                                @foreach ($groups as $heading => $links)
                                    @foreach ($links as [$label, $icon, $route])
                                        <a href="{{ route($route) }}" wire:navigate data-label="{{ $label }}" x-show="$el.dataset.label.toLowerCase().includes(query.trim().toLowerCase())"
                                            class="group flex items-center gap-3 rounded-lg p-2 text-sm font-medium hover:bg-app-surface-low focus:bg-teal-500/10 focus:outline-none">
                                            <span class="rounded-lg bg-app-surface-low p-2 text-app-copy-muted group-focus:text-teal-700 dark:group-focus:text-teal-300"><flux:icon :name="$icon" class="size-4" /></span>
                                            {{ $label }}
                                            <span class="ms-auto hidden text-xs font-normal text-app-copy-muted sm:block">{{ $heading }}</span>
                                            <flux:icon.arrow-turn-down-left class="ms-auto size-4 text-app-copy-muted opacity-0 group-hover:opacity-100 group-focus:opacity-100 sm:ms-0" />
                                        </a>
                                    @endforeach
                                @endforeach
                                <p role="status" x-show="query && !matches.length" class="py-10 text-center text-sm text-app-copy-muted">{{ __('No matching pages.') }}</p>
                            </div>
                            <footer class="flex gap-4 border-t border-app-outline bg-app-surface-low/60 px-5 py-3 text-xs text-app-copy-muted">
                                <span>↑ ↓ {{ __('Navigate') }}</span><span>↵ {{ __('Open') }}</span>
                            </footer>
                        </div>
                    </flux:modal>
                    <span aria-hidden="true" class="h-5 w-px bg-app-outline"></span>
                    <flux:dropdown align="end">
                        <flux:button variant="ghost" :aria-label="__('Appearance')" class="size-9!">
                            <flux:icon.sun x-cloak x-show="$flux.appearance === 'light'" class="size-5" />
                            <flux:icon.moon x-cloak x-show="$flux.appearance === 'dark'" class="size-5" />
                            <flux:icon.computer-desktop x-cloak x-show="$flux.appearance === 'system'" class="size-5" />
                        </flux:button>
                        <flux:menu class="w-48 rounded-xl! p-1.5!">
                            <p class="px-3 py-2 text-xs font-medium text-app-copy-muted">{{ __('Appearance') }}</p>
                            <flux:menu.radio.group x-model="$flux.appearance">
                                @foreach (['light' => 'sun', 'dark' => 'moon', 'system' => 'computer-desktop'] as $mode => $icon)
                                    <flux:menu.radio :value="$mode" class="gap-2.5 rounded-lg! px-3! py-2.5! data-checked:bg-teal-500/10! data-checked:text-teal-800! dark:data-checked:text-teal-200! [&>div:first-child]:order-last [&>div:first-child]:ms-auto [&>div:first-child]:w-auto">
                                        <flux:icon :name="$icon" class="size-4" />{{ __(ucfirst($mode)) }}
                                    </flux:menu.radio>
                                @endforeach
                            </flux:menu.radio.group>
                        </flux:menu>
                    </flux:dropdown>
                </div>
            </header>
            <div class="min-w-0 p-3 sm:p-5 print:p-0">{{ $slot }}</div>
        </flux:main>
        @persist('toast')
            <flux:toast.group><flux:toast /></flux:toast.group>
        @endpersist
        @fluxScripts
    </body>
</html>
