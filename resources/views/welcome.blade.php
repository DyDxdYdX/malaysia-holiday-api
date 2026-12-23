@php
    $baseUrl = url('/api/v1');
    $currentYear = now()->year;
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        @include('partials.head', [
            'title' => 'Malaysia Public & School Holiday API | Free & Verified Holiday Data',
            'description' => 'A free, reliable, and verified public holiday and KPM school holiday API for Malaysia with state-level coverage and easy integrations for Python, JavaScript, and cURL.',
            'canonical' => route('home'),
            'ogType' => 'website',
        ])
    </head>
    <body class="brand-theme app-shell antialiased">
        @include('partials.public-header')

        <main>
            {{-- Hero Section --}}
            <section class="relative overflow-hidden bg-brand-navy py-20 text-white lg:py-28">
                <div class="pointer-events-none absolute inset-0 z-0 opacity-30">
                    <div class="absolute -top-[12%] -left-[10%] size-[48%] rounded-full bg-brand-red blur-[130px]"></div>
                    <div class="absolute top-[18%] -right-[10%] size-[40%] rounded-full bg-brand-gold blur-[130px]"></div>
                    <div class="absolute -bottom-[20%] left-[25%] size-[55%] rounded-full bg-slate-800 blur-[120px]"></div>
                </div>

                <div class="app-container relative z-10 grid items-center gap-14 lg:grid-cols-2">
                    <div class="max-w-2xl">
                        <div class="inline-flex items-center gap-2.5 rounded-full border border-white/10 bg-white/10 px-3.5 py-1.5 text-[11px] font-bold tracking-widest text-brand-gold-soft uppercase backdrop-blur-sm">
                            <span class="relative flex size-2">
                                <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-brand-gold opacity-75"></span>
                                <span class="relative inline-flex size-2 rounded-full bg-brand-gold"></span>
                            </span>
                            {{ __('Free Malaysia Public Holiday API') }}
                            <span class="rounded bg-white/10 px-1.5 py-0.5 font-mono text-[10px] text-white">v1</span>
                        </div>

                        <h1 class="mt-7 text-4xl font-extrabold leading-[1.08] tracking-tight sm:text-5xl xl:text-6xl">
                            {{ __('Verified') }} <span class="text-brand-gold">{{ __('Malaysia Public & School Holidays') }}</span> {{ __('via REST API.') }}
                        </h1>

                        <p class="mt-6 max-w-xl text-base leading-relaxed text-slate-300 sm:text-lg">
                            {{ __('A free, high-integrity public holiday API for Malaysia covering all 13 states, 3 federal territories, and official KPM school holiday calendars. No API key required — ready for production apps, scheduling systems, and scripts.') }}
                        </p>

                        <div class="mt-9 flex flex-wrap items-center gap-4">
                            <flux:button :href="route('api.docs')" variant="primary" class="!px-7 !py-3.5 text-sm font-bold sm:text-base">
                                {{ __('Read API Docs') }}
                            </flux:button>
                            <flux:button :href="route('api.playground')" variant="primary" class="!bg-white/10 !px-7 !py-3.5 text-sm font-bold text-white hover:!bg-white/15 sm:text-base">
                                {{ __('Open Playground') }}
                            </flux:button>
                            <a href="{{ route('holidays.calendar') }}" class="inline-flex items-center gap-1.5 px-2 py-2 text-sm font-semibold text-slate-300 transition-colors hover:text-brand-gold">
                                {{ __('Browse Calendar') }}
                                <flux:icon.arrow-right class="size-4" />
                            </a>
                        </div>

                        <div class="mt-8 flex flex-wrap items-center gap-x-6 gap-y-2 text-xs font-medium text-slate-400">
                            <span class="inline-flex items-center gap-1.5">
                                <flux:icon.check-circle class="size-4 text-emerald-400" />
                                {{ __('No API key needed') }}
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <flux:icon.check-circle class="size-4 text-emerald-400" />
                                {{ __('300 req/min per IP') }}
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <flux:icon.check-circle class="size-4 text-emerald-400" />
                                {{ __('JPM & KPM official sources') }}
                            </span>
                        </div>
                    </div>

                    {{-- Interactive Hero Code Card --}}
                    <div
                        class="relative"
                        x-data="{
                            activeTab: 'response',
                            copied: false,
                            snippets: {
                                response: @js(json_encode([
                                    'data' => [[
                                        'name' => 'Pesta Kaamatan',
                                        'date' => '2026-05-30',
                                        'day_name' => 'Saturday',
                                        'is_subject_to_change' => false,
                                    ]],
                                    'meta' => [
                                        'year' => 2026,
                                        'count' => 1,
                                        'state' => 'SBH',
                                    ],
                                ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)),
                                curl: @js('curl "'.$baseUrl.'/holidays?year=2026&state=SBH"'),
                                javascript: @js("const res = await fetch('{$baseUrl}/holidays?year=2026&state=SBH');\nconst { data, meta } = await res.json();\nconsole.log(data);"),
                                python: @js("import requests\n\nresponse = requests.get(\n    '{$baseUrl}/holidays',\n    params={'year': 2026, 'state': 'SBH'},\n)\nholidays = response.json()['data']"),
                            },
                            copyActive() {
                                navigator.clipboard.writeText(this.snippets[this.activeTab]);
                                this.copied = true;
                                setTimeout(() => this.copied = false, 2000);
                            }
                        }"
                    >
                        <div class="pointer-events-none absolute -inset-4 rounded-[2rem] bg-brand-gold/10 blur-2xl"></div>
                        <div class="relative overflow-hidden rounded-2xl border border-white/10 bg-app-code shadow-2xl">
                            <div class="flex items-center justify-between gap-2 border-b border-white/10 bg-white/5 px-4 py-2.5">
                                <div class="flex flex-wrap gap-1">
                                    @foreach (['response' => 'JSON', 'curl' => 'cURL', 'javascript' => 'JavaScript', 'python' => 'Python'] as $tabKey => $tabLabel)
                                        <button
                                            type="button"
                                            @click="activeTab = '{{ $tabKey }}'"
                                            :class="activeTab === '{{ $tabKey }}' ? 'bg-white/15 text-brand-gold font-bold' : 'text-slate-400 hover:text-slate-200'"
                                            class="cursor-pointer rounded-md px-2.5 py-1 font-mono text-[11px] tracking-wide transition-colors"
                                        >
                                            {{ $tabLabel }}
                                        </button>
                                    @endforeach
                                </div>
                                <button
                                    type="button"
                                    @click="copyActive()"
                                    class="inline-flex cursor-pointer items-center gap-1.5 rounded-md bg-white/5 px-2.5 py-1 text-[11px] font-semibold text-slate-300 transition-colors hover:bg-white/10 hover:text-white"
                                >
                                    <span x-text="copied ? 'Copied' : 'Copy'">Copy</span>
                                </button>
                            </div>
                            <div class="border-b border-white/5 bg-white/[0.02] px-5 py-2 font-mono text-xs text-slate-400">
                                <span class="mr-2 font-bold text-emerald-400">GET</span>/api/v1/holidays?year=2026&amp;state=SBH
                            </div>
                            <div class="p-5 sm:p-6">
                                <div x-show="activeTab === 'response'">
                                    <pre class="overflow-x-auto font-mono text-xs leading-relaxed text-slate-300 sm:text-sm"><code>{
  <span class="text-brand-gold">"data"</span>: [
    {
      <span class="text-brand-red-bright">"name"</span>: <span class="text-emerald-400">"Pesta Kaamatan"</span>,
      <span class="text-brand-red-bright">"date"</span>: <span class="text-emerald-400">"2026-05-30"</span>,
      <span class="text-brand-red-bright">"day_name"</span>: <span class="text-emerald-400">"Saturday"</span>,
      <span class="text-brand-red-bright">"is_subject_to_change"</span>: <span class="text-brand-gold">false</span>
    }
  ],
  <span class="text-brand-gold">"meta"</span>: {
    <span class="text-brand-red-bright">"year"</span>: <span class="text-brand-gold">2026</span>,
    <span class="text-brand-red-bright">"count"</span>: <span class="text-brand-gold">1</span>,
    <span class="text-brand-red-bright">"state"</span>: <span class="text-emerald-400">"SBH"</span>
  }
}</code></pre>
                                </div>
                                <div x-cloak x-show="activeTab === 'curl'">
                                    <pre class="overflow-x-auto font-mono text-xs leading-relaxed text-slate-300 sm:text-sm"><code><span class="text-brand-gold">curl</span> <span class="text-emerald-400">"{{ $baseUrl }}/holidays?year=2026&amp;state=SBH"</span></code></pre>
                                </div>
                                <div x-cloak x-show="activeTab === 'javascript'">
                                    <pre class="overflow-x-auto font-mono text-xs leading-relaxed text-slate-300 sm:text-sm"><code><span class="text-brand-gold">const</span> res = <span class="text-brand-gold">await</span> fetch(<span class="text-emerald-400">'{{ $baseUrl }}/holidays?year=2026&amp;state=SBH'</span>);
<span class="text-brand-gold">const</span> { data, meta } = <span class="text-brand-gold">await</span> res.json();
console.log(data);</code></pre>
                                </div>
                                <div x-cloak x-show="activeTab === 'python'">
                                    <pre class="overflow-x-auto font-mono text-xs leading-relaxed text-slate-300 sm:text-sm"><code><span class="text-brand-gold">import</span> requests

response = requests.get(
    <span class="text-emerald-400">'{{ $baseUrl }}/holidays'</span>,
    params={<span class="text-emerald-400">'year'</span>: <span class="text-brand-gold">2026</span>, <span class="text-emerald-400">'state'</span>: <span class="text-emerald-400">'SBH'</span>},
)
holidays = response.json()[<span class="text-emerald-400">'data'</span>]</code></pre>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Highlights Strip --}}
            <section class="border-b border-app-outline bg-app-surface-card py-10">
                <div class="app-container grid grid-cols-2 gap-6 lg:grid-cols-4">
                    <div class="flex items-start gap-3.5">
                        <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand-red/10 text-brand-red dark:bg-brand-red/20 dark:text-brand-red-bright">
                            <flux:icon.globe-asia-australia class="size-5" />
                        </div>
                        <div>
                            <div class="text-base font-extrabold text-brand-navy dark:text-white">{{ __('16 Regions') }}</div>
                            <p class="mt-0.5 text-xs text-app-copy-muted">{{ __('13 states & 3 federal territories') }}</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-3.5">
                        <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand-red/10 text-brand-red dark:bg-brand-red/20 dark:text-brand-red-bright">
                            <flux:icon.academic-cap class="size-5" />
                        </div>
                        <div>
                            <div class="text-base font-extrabold text-brand-navy dark:text-white">{{ __('KPM School Breaks') }}</div>
                            <p class="mt-0.5 text-xs text-app-copy-muted">{{ __('Group A & B term & festival holidays') }}</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-3.5">
                        <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand-red/10 text-brand-red dark:bg-brand-red/20 dark:text-brand-red-bright">
                            <flux:icon.shield-check class="size-5" />
                        </div>
                        <div>
                            <div class="text-base font-extrabold text-brand-navy dark:text-white">{{ __('Human Verified') }}</div>
                            <p class="mt-0.5 text-xs text-app-copy-muted">{{ __('Reviewed from official JPM & KPM PDFs') }}</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-3.5">
                        <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand-red/10 text-brand-red dark:bg-brand-red/20 dark:text-brand-red-bright">
                            <flux:icon.bolt class="size-5" />
                        </div>
                        <div>
                            <div class="text-base font-extrabold text-brand-navy dark:text-white">{{ __('Open Access') }}</div>
                            <p class="mt-0.5 text-xs text-app-copy-muted">{{ __('No API key • 300 req/min per IP') }}</p>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Features Grid --}}
            <section id="features" class="py-20 sm:py-28">
                <div class="app-container">
                    <div class="mx-auto max-w-2xl text-center">
                        <p class="app-label text-brand-red">{{ __('Platform Capabilities') }}</p>
                        <h2 class="mt-3 text-3xl font-extrabold tracking-tight text-brand-navy sm:text-4xl dark:text-white">
                            {{ __('Everything you need for Malaysian date logic.') }}
                        </h2>
                        <p class="mt-4 text-base leading-relaxed text-app-copy-muted sm:text-lg">
                            {{ __('Stop scraping brittle spreadsheets. Query clean, published holiday data backed by official government gazettes and KPM academic calendars.') }}
                        </p>
                    </div>

                    <div class="mt-14 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                        @foreach ([
                            ['Federal & state public holidays', 'map', 'Accurate regional scoping across all 13 states and 3 federal territories, including state-only observances like Pesta Kaamatan and Hari Gawai.'],
                            ['KPM school holiday calendar', 'academic-cap', 'Dedicated endpoints for Ministry of Education term breaks and extra festival days, grouped by KPM Group A and Group B states.'],
                            ['Instant date check endpoints', 'calendar-days', 'Ask if any YYYY-MM-DD date is a public holiday or school break for a given state and receive a clean boolean response.'],
                            ['Official source attribution', 'document-text', 'Every record traces back to archived JPM schedules, state gazettes, or KPM PDFs — optionally returned with include_source=1.'],
                            ['Admin review & live overrides', 'shield-check', 'Draft and rejected records never leak to the API. Sudden gazetted holiday changes are applied immediately via controlled overrides.'],
                            ['Public calendar & playground', 'sparkles', 'Browse published holidays by year and state in the web calendar, or test all 5 endpoints live in your browser with zero setup.'],
                        ] as [$title, $icon, $copy])
                            <article class="group app-card p-7">
                                <div class="mb-5 flex size-11 items-center justify-center rounded-xl bg-brand-navy text-white transition-transform group-hover:scale-105 dark:bg-brand-red">
                                    <flux:icon :name="$icon" class="size-5" />
                                </div>
                                <h3 class="text-lg font-bold text-brand-navy dark:text-white">{{ __($title) }}</h3>
                                <p class="mt-3 text-sm leading-relaxed text-app-copy-muted">{{ __($copy) }}</p>
                            </article>
                        @endforeach
                    </div>
                </div>
            </section>

            {{-- API Showcase Section --}}
            <section id="api" class="border-y border-app-outline bg-app-surface-low py-20 sm:py-28">
                <div class="app-container grid gap-12 lg:grid-cols-[0.85fr_1.15fr] lg:items-center">
                    <div>
                        <p class="app-label text-brand-red">{{ __('Developer First') }}</p>
                        <h2 class="mt-3 text-3xl font-extrabold tracking-tight text-brand-navy sm:text-4xl dark:text-white">
                            {{ __('Clean JSON for both public & school holidays.') }}
                        </h2>
                        <p class="mt-4 text-base leading-relaxed text-app-copy-muted sm:text-lg">
                            {{ __('Five focused, versioned REST endpoints with ISO-8601 dates, predictable metadata, and consistent JSON error envelopes.') }}
                        </p>

                        <div class="mt-8 space-y-3">
                            @foreach ([
                                ['GET /api/v1/holidays', 'List published public holidays by year & state'],
                                ['GET /api/v1/holidays/check', 'Check if a specific date is a public holiday'],
                                ['GET /api/v1/school-holidays', 'List KPM school breaks by year, state, group, or type'],
                                ['GET /api/v1/school-holidays/check', 'Check if a date falls inside a school holiday'],
                                ['GET /api/v1/states', 'List all 16 supported Malaysian state codes'],
                            ] as [$endpointPath, $endpointDesc])
                                <div class="flex flex-col gap-1 rounded-xl border border-app-outline bg-app-surface-card px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                                    <code class="font-mono text-xs font-bold text-brand-navy dark:text-white">{{ $endpointPath }}</code>
                                    <span class="text-xs text-app-copy-muted">{{ __($endpointDesc) }}</span>
                                </div>
                            @endforeach
                        </div>

                        <div class="mt-8 flex flex-wrap gap-3">
                            <flux:button :href="route('api.docs')" variant="primary">{{ __('Explore Full Reference') }}</flux:button>
                            <flux:button :href="route('api.playground')" variant="ghost">{{ __('Test in Playground') }}</flux:button>
                        </div>
                    </div>

                    <div
                        class="app-code-block"
                        x-data="{
                            tab: 'public',
                            copied: false,
                            commands: {
                                public: @js('curl "'.$baseUrl.'/holidays/check?date=2026-05-30&state=SBH"'),
                                school: @js('curl "'.$baseUrl.'/school-holidays/check?date=2027-03-08&state=SGR"'),
                            },
                            copy() {
                                navigator.clipboard.writeText(this.commands[this.tab]);
                                this.copied = true;
                                setTimeout(() => this.copied = false, 2000);
                            }
                        }"
                    >
                        <div class="mb-4 flex flex-wrap items-center justify-between gap-3 border-b border-white/10 pb-3">
                            <div class="flex items-center gap-1.5">
                                <button
                                    type="button"
                                    @click="tab = 'public'"
                                    :class="tab === 'public' ? 'bg-white/15 text-brand-gold font-bold' : 'text-slate-400 hover:text-white'"
                                    class="cursor-pointer rounded-md px-2.5 py-1 font-mono text-xs transition-colors"
                                >
                                    Public Holiday Check
                                </button>
                                <button
                                    type="button"
                                    @click="tab = 'school'"
                                    :class="tab === 'school' ? 'bg-white/15 text-brand-gold font-bold' : 'text-slate-400 hover:text-white'"
                                    class="cursor-pointer rounded-md px-2.5 py-1 font-mono text-xs transition-colors"
                                >
                                    School Holiday Check
                                </button>
                            </div>
                            <button
                                type="button"
                                @click="copy()"
                                class="cursor-pointer rounded-md bg-white/10 px-2.5 py-1 font-sans text-xs font-semibold text-white transition-colors hover:bg-white/15"
                            >
                                <span x-text="copied ? 'Copied' : 'Copy cURL'">Copy cURL</span>
                            </button>
                        </div>

                        <div x-show="tab === 'public'">
                            <pre class="overflow-x-auto font-mono text-xs leading-relaxed sm:text-sm"><code><span class="text-brand-gold">curl</span> <span class="text-emerald-400">"{{ $baseUrl }}/holidays/check?date=2026-05-30&amp;state=SBH"</span>

{
  <span class="text-brand-red-bright">"date"</span>: <span class="text-emerald-400">"2026-05-30"</span>,
  <span class="text-brand-red-bright">"state_code"</span>: <span class="text-emerald-400">"SBH"</span>,
  <span class="text-brand-red-bright">"is_holiday"</span>: <span class="text-brand-gold">true</span>,
  <span class="text-brand-red-bright">"holidays"</span>: [
    {
      <span class="text-brand-red-bright">"name"</span>: <span class="text-emerald-400">"Pesta Kaamatan"</span>,
      <span class="text-brand-red-bright">"state_codes"</span>: [<span class="text-emerald-400">"SBH"</span>],
      <span class="text-brand-red-bright">"is_subject_to_change"</span>: <span class="text-brand-gold">false</span>
    }
  ]
}</code></pre>
                        </div>

                        <div x-cloak x-show="tab === 'school'">
                            <pre class="overflow-x-auto font-mono text-xs leading-relaxed sm:text-sm"><code><span class="text-brand-gold">curl</span> <span class="text-emerald-400">"{{ $baseUrl }}/school-holidays/check?date=2027-03-08&amp;state=SGR"</span>

{
  <span class="text-brand-red-bright">"date"</span>: <span class="text-emerald-400">"2027-03-08"</span>,
  <span class="text-brand-red-bright">"state_code"</span>: <span class="text-emerald-400">"SGR"</span>,
  <span class="text-brand-red-bright">"is_school_holiday"</span>: <span class="text-brand-gold">true</span>,
  <span class="text-brand-red-bright">"school_holidays"</span>: [
    {
      <span class="text-brand-red-bright">"name"</span>: <span class="text-emerald-400">"Cuti Penggal 1"</span>,
      <span class="text-brand-red-bright">"type"</span>: <span class="text-emerald-400">"term_break"</span>,
      <span class="text-brand-red-bright">"group"</span>: <span class="text-emerald-400">"B"</span>,
      <span class="text-brand-red-bright">"start_date"</span>: <span class="text-emerald-400">"2027-03-06"</span>,
      <span class="text-brand-red-bright">"end_date"</span>: <span class="text-emerald-400">"2027-03-14"</span>,
      <span class="text-brand-red-bright">"duration_days"</span>: <span class="text-brand-gold">9</span>
    }
  ]
}</code></pre>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Workflow Section --}}
            <section id="workflow" class="relative overflow-hidden bg-brand-navy py-20 text-white sm:py-28">
                <div class="app-container relative z-10 grid gap-14 lg:grid-cols-2 lg:items-center">
                    <div>
                        <p class="app-label text-brand-gold">{{ __('Data Integrity Pipeline') }}</p>
                        <h2 class="mt-3 text-3xl font-extrabold tracking-tight sm:text-4xl">
                            {{ __('From official PDF to verified JSON.') }}
                        </h2>
                        <p class="mt-4 text-base leading-relaxed text-slate-300 sm:text-lg">
                            {{ __('Every holiday record goes through a structured ingestion and review workflow before it is published to the public API.') }}
                        </p>

                        <div class="mt-10 space-y-6">
                            @foreach ([
                                ['1', 'Official Source Archive', 'JPM federal schedules, state gazettes, and KPM academic calendars are archived with source metadata.'],
                                ['2', 'Human Batch Review', 'Extracted records stay in draft batches until verified against the original state applicability grid.'],
                                ['3', 'Instant Publication & Overrides', 'Approved holidays go live immediately, with auditable manual overrides for gazetted amendments.'],
                            ] as [$step, $heading, $detail])
                                <div class="flex gap-5">
                                    <div class="flex size-9 shrink-0 items-center justify-center rounded-full border border-brand-gold/40 bg-brand-gold/10 font-mono text-sm font-bold text-brand-gold">
                                        {{ $step }}
                                    </div>
                                    <div>
                                        <h3 class="text-base font-bold text-white">{{ __($heading) }}</h3>
                                        <p class="mt-1 text-sm leading-relaxed text-slate-400">{{ __($detail) }}</p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div class="space-y-4 sm:pt-8">
                            <div class="rounded-2xl border border-white/10 bg-white/5 p-6 backdrop-blur-sm">
                                <flux:icon.document-text class="mb-3 size-7 text-brand-gold" />
                                <div class="text-2xl font-extrabold">JPM &amp; KPM</div>
                                <div class="mt-1 text-xs font-semibold tracking-wider text-slate-400 uppercase">{{ __('Official PDFs') }}</div>
                            </div>
                            <div class="rounded-2xl border border-white/10 bg-white/5 p-6 backdrop-blur-sm">
                                <flux:icon.shield-check class="mb-3 size-7 text-emerald-400" />
                                <div class="text-2xl font-extrabold">100%</div>
                                <div class="mt-1 text-xs font-semibold tracking-wider text-slate-400 uppercase">{{ __('Published Only') }}</div>
                            </div>
                        </div>
                        <div class="space-y-4">
                            <div class="rounded-2xl border border-white/10 bg-white/5 p-6 backdrop-blur-sm">
                                <flux:icon.map class="mb-3 size-7 text-brand-red-bright" />
                                <div class="text-2xl font-extrabold">13 + 3</div>
                                <div class="mt-1 text-xs font-semibold tracking-wider text-slate-400 uppercase">{{ __('States & FTs') }}</div>
                            </div>
                            <div class="rounded-2xl border border-white/10 bg-white/5 p-6 backdrop-blur-sm">
                                <flux:icon.code-bracket class="mb-3 size-7 text-brand-red-bright" />
                                <div class="text-2xl font-extrabold">REST v1</div>
                                <div class="mt-1 text-xs font-semibold tracking-wider text-slate-400 uppercase">{{ __('Stable JSON') }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Interactive Playground & Calendar CTA --}}
            <section class="py-20 sm:py-28">
                <div class="app-container grid gap-12 lg:grid-cols-2 lg:items-center">
                    <div>
                        <p class="app-label text-brand-red">{{ __('Interactive Tools') }}</p>
                        <h2 class="mt-3 text-3xl font-extrabold tracking-tight text-brand-navy sm:text-4xl dark:text-white">
                            {{ __('Try every endpoint in the') }} <span class="text-brand-red">{{ __('Playground') }}</span>.
                        </h2>
                        <p class="mt-4 text-base leading-relaxed text-app-copy-muted sm:text-lg">
                            {{ __('No Postman or terminal needed. Pick any public or school holiday endpoint, configure parameters via dropdowns, and inspect the live JSON response right in your browser.') }}
                        </p>
                        <ul class="mt-7 space-y-3 text-sm text-app-copy-muted">
                            @foreach ([
                                'Test all 5 public and school holiday endpoints live',
                                'Filter by year, state code, date, and source metadata',
                                'Copy the generated request URL, cURL command, or JSON payload',
                                'Or browse the visual holiday calendar for '.$currentYear,
                            ] as $item)
                                <li class="flex items-center gap-3">
                                    <span class="flex size-5 shrink-0 items-center justify-center rounded-full bg-emerald-100 dark:bg-emerald-400/20">
                                        <flux:icon.check class="size-3 text-emerald-600 dark:text-emerald-400" />
                                    </span>
                                    {{ __($item) }}
                                </li>
                            @endforeach
                        </ul>
                        <div class="mt-9 flex flex-wrap gap-3">
                            <flux:button :href="route('api.playground')" variant="primary" class="!px-7 !py-3.5 text-sm font-bold sm:text-base">
                                {{ __('Open API Playground') }}
                            </flux:button>
                            <flux:button :href="route('holidays.calendar')" variant="ghost" class="!px-6 !py-3.5 text-sm font-bold sm:text-base">
                                {{ __('View Holiday Calendar') }}
                            </flux:button>
                        </div>
                    </div>

                    {{-- Updated Playground Preview Card --}}
                    <div class="relative">
                        <div class="pointer-events-none absolute -inset-4 rounded-[2rem] bg-brand-red/5 blur-2xl dark:bg-brand-red/10"></div>
                        <div class="relative overflow-hidden rounded-2xl border border-app-outline bg-app-surface-card shadow-xl">
                            <div class="flex items-center gap-3 border-b border-app-outline bg-app-surface-low px-4 py-3">
                                <div class="flex gap-1.5">
                                    <div class="size-2.5 rounded-full bg-red-400/70"></div>
                                    <div class="size-2.5 rounded-full bg-amber-400/70"></div>
                                    <div class="size-2.5 rounded-full bg-emerald-400/70"></div>
                                </div>
                                <div class="flex-1 truncate rounded-md bg-app-code px-3 py-1 font-mono text-[11px] text-slate-400">{{ route('api.playground') }}</div>
                            </div>

                            <div class="grid sm:grid-cols-[175px_1fr] sm:divide-x sm:divide-app-outline">
                                <div class="space-y-1 border-b border-app-outline p-3 sm:border-b-0">
                                    <div class="rounded-md bg-brand-red/10 px-2.5 py-1.5 font-mono text-[11px] font-bold text-brand-red">GET /holidays</div>
                                    <div class="px-2.5 py-1.5 font-mono text-[11px] text-app-copy-muted">GET /holidays/check</div>
                                    <div class="px-2.5 py-1.5 font-mono text-[11px] text-app-copy-muted">GET /school-holidays</div>
                                    <div class="px-2.5 py-1.5 font-mono text-[11px] text-app-copy-muted">GET /school-holidays/check</div>
                                    <div class="px-2.5 py-1.5 font-mono text-[11px] text-app-copy-muted">GET /states</div>
                                    <div class="pt-3">
                                        <a href="{{ route('api.playground') }}" class="block w-full rounded-lg bg-brand-red py-2 text-center text-xs font-bold text-white transition-colors hover:bg-brand-red/90">
                                            {{ __('Send Request →') }}
                                        </a>
                                    </div>
                                </div>
                                <div class="bg-app-code p-4">
                                    <div class="mb-2 flex items-center gap-2">
                                        <span class="rounded-full bg-emerald-400/20 px-2 py-0.5 font-mono text-[10px] font-bold text-emerald-400">HTTP 200</span>
                                        <span class="font-mono text-[10px] text-slate-500">application/json</span>
                                    </div>
                                    <pre class="overflow-x-auto font-mono text-[11px] leading-relaxed text-slate-400"><code>{
  <span class="text-brand-gold">"data"</span>: [
    {
      <span class="text-slate-200">"name"</span>: <span class="text-emerald-400">"Pesta Kaamatan"</span>,
      <span class="text-slate-200">"date"</span>: <span class="text-emerald-400">"2026-05-30"</span>,
      <span class="text-slate-200">"day_name"</span>: <span class="text-emerald-400">"Saturday"</span>,
      <span class="text-slate-200">"is_subject_to_change"</span>: <span class="text-brand-gold">false</span>
    }
  ],
  <span class="text-brand-gold">"meta"</span>: {
    <span class="text-slate-200">"year"</span>: <span class="text-brand-gold">2026</span>,
    <span class="text-slate-200">"count"</span>: <span class="text-brand-gold">1</span>,
    <span class="text-slate-200">"state"</span>: <span class="text-emerald-400">"SBH"</span>
  }
}</code></pre>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </main>

        @include('partials.public-footer')

        @fluxScripts
    </body>
</html>
