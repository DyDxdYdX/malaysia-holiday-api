<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-app-surface text-app-copy">
        <flux:sidebar sticky collapsible="mobile" class="dark border-e border-white/5 bg-linear-to-b from-brand-navy to-brand-navy-muted text-slate-300 shadow-2xl">
            <flux:sidebar.header class="mb-4">
                <x-app-logo :sidebar="true" href="{{ route('dashboard') }}" wire:navigate class="transition-transform hover:scale-[1.02]" />
                <flux:sidebar.collapse class="lg:hidden" />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                <flux:sidebar.group :heading="__('Console')">
                    <flux:sidebar.item icon="home" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate class="font-semibold tracking-wide transition-all hover:bg-white/5">
                        {{ __('Dashboard') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item icon="chart-bar" :href="route('admin.analytics')" :current="request()->routeIs('admin.analytics')" wire:navigate class="font-semibold tracking-wide transition-all hover:bg-white/5">
                        {{ __('Analytics') }}
                    </flux:sidebar.item>
                </flux:sidebar.group>

                <flux:sidebar.group :heading="__('Data Operations')" class="mt-4">
                    <flux:sidebar.item icon="document-duplicate" :href="route('admin.sources.index')" :current="request()->routeIs('admin.sources.*')" wire:navigate class="font-semibold tracking-wide transition-all hover:bg-white/5">
                        {{ __('Sources') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item icon="archive-box" :href="route('admin.batches.index')" :current="request()->routeIs('admin.batches.*')" wire:navigate class="font-semibold tracking-wide transition-all hover:bg-white/5">
                        {{ __('Import Batches') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item icon="calendar-days" :href="route('admin.holidays.index')" :current="request()->routeIs('admin.holidays.index') || request()->routeIs('admin.holidays.create') || request()->routeIs('admin.holidays.edit')" wire:navigate class="font-semibold tracking-wide transition-all hover:bg-white/5">
                        {{ __('Holiday Records') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item icon="calendar" :href="route('admin.holidays.calendar')" :current="request()->routeIs('admin.holidays.calendar')" wire:navigate class="font-semibold tracking-wide transition-all hover:bg-white/5">
                        {{ __('Holiday Calendar') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item icon="academic-cap" :href="route('admin.school-holidays.index')" :current="request()->routeIs('admin.school-holidays.*')" wire:navigate class="font-semibold tracking-wide transition-all hover:bg-white/5">
                        {{ __('School Holidays') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item icon="pencil-square" :href="route('admin.overrides.index')" :current="request()->routeIs('admin.overrides.*')" wire:navigate class="font-semibold tracking-wide transition-all hover:bg-white/5">
                        {{ __('Overrides') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item icon="document-text" :href="route('admin.audit-logs.index')" :current="request()->routeIs('admin.audit-logs.*')" wire:navigate class="font-semibold tracking-wide transition-all hover:bg-white/5">
                        {{ __('Audit Logs') }}
                    </flux:sidebar.item>
                </flux:sidebar.group>
            </flux:sidebar.nav>

            <flux:spacer />

            <flux:sidebar.nav>
                <flux:sidebar.item icon="cog-6-tooth" :href="route('profile.edit')" :current="request()->routeIs('profile.*') || request()->routeIs('appearance.*') || request()->routeIs('security.*')" wire:navigate class="font-semibold tracking-wide transition-all hover:bg-white/5">
                    {{ __('Settings') }}
                </flux:sidebar.item>
            </flux:sidebar.nav>

            <x-desktop-user-menu class="hidden border-t border-white/5 pt-4 lg:block" :name="auth()->user()->name" />
        </flux:sidebar>

        <!-- Mobile User Menu -->
        <flux:header class="border-b border-app-outline bg-app-surface-card lg:hidden">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

            <flux:spacer />

            <flux:dropdown position="top" align="end">
                <flux:profile
                    :initials="auth()->user()->initials()"
                    icon-trailing="chevron-down"
                    avatar:class="bg-accent text-accent-foreground"
                />

                <flux:menu>
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                <flux:avatar
                                    :name="auth()->user()->name"
                                    :initials="auth()->user()->initials()"
                                    class="bg-accent text-accent-foreground"
                                />

                                <div class="grid flex-1 text-start text-sm leading-tight">
                                    <flux:heading class="truncate">{{ auth()->user()->name }}</flux:heading>
                                    <flux:text class="truncate">{{ auth()->user()->email }}</flux:text>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>
                            {{ __('Settings') }}
                        </flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item
                            as="button"
                            type="submit"
                            icon="arrow-right-start-on-rectangle"
                            class="w-full cursor-pointer"
                            data-test="logout-button"
                        >
                            {{ __('Log out') }}
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:header>

        {{ $slot }}

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
