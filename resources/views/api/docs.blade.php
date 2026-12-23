@php
    use App\Support\MalaysiaStates;

    $baseUrl = url('/api/v1');
    $schoolGroups = MalaysiaStates::schoolGroups();
    $stateCodes = collect(MalaysiaStates::options())
        ->map(fn (string $name, string $code) => [
            'code' => $code,
            'name' => $name,
            'group' => in_array($code, $schoolGroups['A'], true) ? 'A' : 'B',
        ])
        ->values()
        ->all();

    $markdownDocs = trim(view('api.docs-markdown', [
        'baseUrl' => $baseUrl,
        'stateCodes' => $stateCodes,
    ])->render());

    $tocGroups = [
        'Overview' => [
            ['href' => '#quick-start', 'label' => 'Quick Start'],
            ['href' => '#rate-limiting', 'label' => 'Rate Limiting'],
        ],
        'Public Holidays' => [
            ['href' => '#states', 'label' => 'GET /states'],
            ['href' => '#holidays', 'label' => 'GET /holidays'],
            ['href' => '#holiday-check', 'label' => 'GET /holidays/check'],
        ],
        'School Holidays (KPM)' => [
            ['href' => '#school-holidays', 'label' => 'GET /school-holidays'],
            ['href' => '#school-holiday-check', 'label' => 'GET /school-holidays/check'],
        ],
        'Reference' => [
            ['href' => '#state-codes', 'label' => 'State Codes & Groups'],
            ['href' => '#errors', 'label' => 'Error Responses'],
        ],
    ];
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        @include('partials.head', [
            'title' => 'API Documentation',
            'description' => 'Reference documentation for Malaysia Holiday API v1 endpoints, public holidays, KPM school holidays, rate limits, state codes, and error response formats.',
            'canonical' => route('api.docs'),
            'ogType' => 'article',
        ])
    </head>
    <body class="brand-theme app-shell antialiased">
        @include('partials.public-header')

        <main>
            {{-- Documentation Hero --}}
            <section class="relative overflow-hidden border-b border-app-outline bg-app-surface-card py-12 sm:py-16">
                <div class="app-container grid gap-8 lg:grid-cols-[1fr_380px] lg:items-center">
                    <div>
                        <div class="inline-flex items-center gap-2 rounded-full bg-brand-red/10 px-3 py-1 font-mono text-xs font-bold text-brand-red dark:bg-brand-red/20 dark:text-brand-red-bright">
                            REST API v1
                        </div>
                        <h1 class="mt-4 text-3xl font-extrabold tracking-tight text-brand-navy sm:text-4xl dark:text-white">
                            API Documentation (v1)
                        </h1>
                        <p class="mt-3 max-w-2xl text-base leading-relaxed text-app-copy-muted sm:text-lg">
                            Public Malaysia public holiday and Ministry of Education (KPM) school holiday data by year, state, and date. All endpoints return JSON and only expose published records.
                        </p>

                        <div class="mt-6 flex flex-wrap items-center gap-3">
                            <flux:button :href="route('api.playground')" variant="primary" size="sm">
                                {{ __('Open Interactive Playground') }}
                            </flux:button>
                            <div
                                x-data="{
                                    copied: false,
                                    markdown: @js($markdownDocs),
                                    async copyMarkdown() {
                                        try {
                                            await navigator.clipboard.writeText(this.markdown);
                                            this.copied = true;
                                            setTimeout(() => this.copied = false, 2000);
                                        } catch {
                                            window.open(@js(route('api.docs.markdown')), '_blank', 'noopener');
                                        }
                                    }
                                }"
                                class="inline-flex items-center gap-1"
                            >
                                <flux:button
                                    type="button"
                                    size="sm"
                                    x-on:click="copyMarkdown()"
                                    title="{{ __('Copy full API documentation as Markdown for AI assistants or docs') }}"
                                >
                                    <flux:icon.clipboard-document x-show="!copied" class="size-4" />
                                    <flux:icon.check x-cloak x-show="copied" class="size-4 text-emerald-600 dark:text-emerald-400" />
                                    <span x-text="copied ? @js(__('Copied Markdown')) : @js(__('Copy as Markdown'))">{{ __('Copy as Markdown') }}</span>
                                </flux:button>
                                <flux:button
                                    :href="route('api.docs.markdown')"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    variant="ghost"
                                    size="sm"
                                    title="{{ __('Open raw Markdown documentation') }}"
                                >
                                    {{ __('View .md') }}
                                </flux:button>
                            </div>
                            <flux:button :href="route('holidays.calendar')" variant="ghost" size="sm">
                                {{ __('Browse Public Calendar') }}
                            </flux:button>
                        </div>
                    </div>

                    {{-- Base URL & Quick Spec Card --}}
                    <div
                        class="app-card p-5"
                        x-data="{
                            copied: false,
                            copyBase() {
                                navigator.clipboard.writeText(@js($baseUrl));
                                this.copied = true;
                                setTimeout(() => this.copied = false, 2000);
                            }
                        }"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span class="app-label text-app-copy-muted">Base URL</span>
                            <button
                                type="button"
                                @click="copyBase()"
                                class="cursor-pointer rounded-md px-2 py-0.5 text-xs font-semibold text-app-copy-muted transition-colors hover:bg-app-surface-low hover:text-app-copy"
                            >
                                <span x-text="copied ? 'Copied' : 'Copy'">Copy</span>
                            </button>
                        </div>
                        <code class="mt-2 block overflow-x-auto rounded-lg bg-app-code px-3.5 py-2.5 font-mono text-xs text-slate-100 sm:text-sm">{{ $baseUrl }}</code>

                        <div class="mt-4 grid grid-cols-3 gap-3 border-t border-app-outline pt-4 text-xs">
                            <div>
                                <div class="font-bold text-brand-navy dark:text-white">Auth</div>
                                <div class="mt-0.5 text-app-copy-muted">None</div>
                            </div>
                            <div>
                                <div class="font-bold text-brand-navy dark:text-white">Format</div>
                                <div class="mt-0.5 text-app-copy-muted">JSON</div>
                            </div>
                            <div>
                                <div class="font-bold text-brand-navy dark:text-white">Rate Limit</div>
                                <div class="mt-0.5 text-app-copy-muted">300 / min</div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Highlights + Optional Feedback Banner --}}
                <div class="app-container mt-8 space-y-5">
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <div class="rounded-xl border border-app-outline bg-app-surface p-4">
                            <div class="text-sm font-bold text-brand-navy dark:text-white">No API key</div>
                            <p class="mt-1 text-xs leading-relaxed text-app-copy-muted">Public consumers do not need an account, bearer token, or request header.</p>
                        </div>
                        <div class="rounded-xl border border-app-outline bg-app-surface p-4">
                            <div class="text-sm font-bold text-brand-navy dark:text-white">Published data only</div>
                            <p class="mt-1 text-xs leading-relaxed text-app-copy-muted">Draft and rejected records are excluded from every API response.</p>
                        </div>
                        <div class="rounded-xl border border-app-outline bg-app-surface p-4">
                            <div class="text-sm font-bold text-brand-navy dark:text-white">Malaysia coverage</div>
                            <p class="mt-1 text-xs leading-relaxed text-app-copy-muted">Supports all 13 states, 3 federal territories, and KPM Group A &amp; B calendars.</p>
                        </div>
                        <div class="rounded-xl border border-app-outline bg-app-surface p-4">
                            <div class="text-sm font-bold text-brand-navy dark:text-white">Fair rate limiting</div>
                            <p class="mt-1 text-xs leading-relaxed text-app-copy-muted">300 requests per minute per IP with standard <code>Retry-After</code> headers.</p>
                        </div>
                    </div>

                    <div class="flex flex-col gap-4 rounded-xl border border-app-outline bg-app-surface-low p-5 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h2 class="text-sm font-bold text-brand-navy dark:text-white">Using this API?</h2>
                            <p class="mt-1 text-sm text-app-copy-muted">Tell us about your project so we can understand who uses the API. The form is optional.</p>
                        </div>
                        <a
                            href="https://forms.gle/WnNu5rCFkHi9JiNbA"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex shrink-0 items-center justify-center rounded-lg bg-brand-red px-4 py-2 text-sm font-bold text-white transition hover:bg-brand-red/90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-red"
                        >
                            Tell us about your project
                        </a>
                    </div>
                </div>
            </section>

            {{-- Main Two-Column Documentation Body --}}
            <div class="app-container py-10 lg:grid lg:grid-cols-[240px_minmax(0,1fr)] lg:gap-10 lg:py-14">
                {{-- Sticky Sidebar Navigation --}}
                <aside class="mb-8 lg:mb-0">
                    <div class="lg:sticky lg:top-24">
                        <nav aria-label="{{ __('Documentation sections') }}" class="app-card p-4">
                            <div class="space-y-5">
                                @foreach ($tocGroups as $groupLabel => $links)
                                    <div>
                                        <p class="px-2 text-[11px] font-bold tracking-wider text-app-copy-muted uppercase">{{ $groupLabel }}</p>
                                        <ul class="mt-2 space-y-0.5">
                                            @foreach ($links as $link)
                                                <li>
                                                    <a
                                                        href="{{ $link['href'] }}"
                                                        class="block rounded-lg px-2.5 py-1.5 text-xs font-semibold text-app-copy-muted transition-colors hover:bg-app-surface-low hover:text-brand-red dark:hover:text-brand-red-bright"
                                                    >
                                                        {{ $link['label'] }}
                                                    </a>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endforeach
                            </div>
                        </nav>
                    </div>
                </aside>

                {{-- Reference Content --}}
                <div class="min-w-0 space-y-12">
                    {{-- Quick Start --}}
                    <section id="quick-start" class="scroll-mt-24 space-y-4">
                        <div>
                            <p class="app-label text-brand-red">Getting Started</p>
                            <h2 class="mt-2 text-2xl font-extrabold tracking-tight text-brand-navy dark:text-white">Quick Start</h2>
                            <p class="mt-2 text-sm leading-relaxed text-app-copy-muted">
                                Make a standard HTTP <code>GET</code> request to any v1 endpoint. No authentication headers are required.
                            </p>
                        </div>

                        <div
                            class="app-card overflow-hidden"
                            x-data="{
                                lang: 'curl',
                                copied: false,
                                examples: {
                                    curl: @js('curl "'.$baseUrl.'/holidays?year=2026&state=SBH"'),
                                    js: @js("const response = await fetch('{$baseUrl}/holidays?year=2026&state=SBH');\nconst payload = await response.json();\nconsole.log(payload.data);"),
                                    python: @js("import requests\n\nres = requests.get('{$baseUrl}/holidays', params={'year': 2026, 'state': 'SBH'})\nres.raise_for_status()\nprint(res.json()['data'])"),
                                },
                                copyCode() {
                                    navigator.clipboard.writeText(this.examples[this.lang]);
                                    this.copied = true;
                                    setTimeout(() => this.copied = false, 2000);
                                }
                            }"
                        >
                            <div class="flex items-center justify-between border-b border-app-outline bg-app-surface-low px-4 py-2.5">
                                <div class="flex gap-1">
                                    @foreach (['curl' => 'cURL', 'js' => 'JavaScript', 'python' => 'Python'] as $k => $label)
                                        <button
                                            type="button"
                                            @click="lang = '{{ $k }}'"
                                            :class="lang === '{{ $k }}' ? 'bg-app-surface-card text-brand-red shadow-xs dark:text-brand-red-bright' : 'text-app-copy-muted hover:text-app-copy'"
                                            class="cursor-pointer rounded-md px-3 py-1 text-xs font-bold transition-colors"
                                        >
                                            {{ $label }}
                                        </button>
                                    @endforeach
                                </div>
                                <button
                                    type="button"
                                    @click="copyCode()"
                                    class="cursor-pointer rounded-md px-2.5 py-1 text-xs font-semibold text-app-copy-muted transition-colors hover:bg-app-outline/60 hover:text-app-copy"
                                >
                                    <span x-text="copied ? 'Copied' : 'Copy'">Copy</span>
                                </button>
                            </div>
                            <div class="bg-app-code p-4 sm:p-5">
                                <pre x-show="lang === 'curl'" class="overflow-x-auto font-mono text-xs leading-relaxed text-slate-100 sm:text-sm"><code>curl "{{ $baseUrl }}/holidays?year=2026&amp;state=SBH"</code></pre>
                                <pre x-cloak x-show="lang === 'js'" class="overflow-x-auto font-mono text-xs leading-relaxed text-slate-100 sm:text-sm"><code>const response = await fetch('{{ $baseUrl }}/holidays?year=2026&amp;state=SBH');
const payload = await response.json();
console.log(payload.data);</code></pre>
                                <pre x-cloak x-show="lang === 'python'" class="overflow-x-auto font-mono text-xs leading-relaxed text-slate-100 sm:text-sm"><code>import requests

res = requests.get('{{ $baseUrl }}/holidays', params={'year': 2026, 'state': 'SBH'})
res.raise_for_status()
print(res.json()['data'])</code></pre>
                            </div>
                        </div>
                    </section>

                    {{-- Endpoints Reference --}}
                    <section id="endpoints" class="scroll-mt-24 space-y-6">
                        <div>
                            <p class="app-label text-brand-red">Endpoints</p>
                            <h2 class="mt-2 text-2xl font-extrabold tracking-tight text-brand-navy dark:text-white">API Reference</h2>
                        </div>

                        {{-- GET /api/v1/states --}}
                        <article id="states" class="app-card scroll-mt-24 overflow-hidden">
                            <div class="border-b border-app-outline p-6">
                                <div class="flex flex-wrap items-center gap-3">
                                    <span class="rounded-md bg-emerald-100 px-2.5 py-1 font-mono text-xs font-bold text-emerald-800 dark:bg-emerald-400/15 dark:text-emerald-200">GET</span>
                                    <h3 class="font-mono text-lg font-bold text-brand-navy sm:text-xl dark:text-white">/api/v1/states</h3>
                                </div>
                                <p class="mt-2.5 text-sm text-app-copy-muted">Returns every supported Malaysia state and federal territory code.</p>
                            </div>
                            <div class="grid gap-6 p-6 lg:grid-cols-2">
                                <div x-data="{ copied: false }">
                                    <div class="flex items-center justify-between">
                                        <h4 class="text-sm font-bold text-brand-navy dark:text-white">Request</h4>
                                        <button type="button" @click="navigator.clipboard.writeText(@js('curl "'.$baseUrl.'/states"')); copied = true; setTimeout(() => copied = false, 2000)" class="cursor-pointer text-xs font-semibold text-app-copy-muted hover:text-brand-red" x-text="copied ? 'Copied' : 'Copy'">Copy</button>
                                    </div>
                                    <pre class="mt-2.5 overflow-x-auto rounded-lg bg-app-code p-4 font-mono text-xs leading-relaxed text-slate-100 sm:text-sm"><code>curl "{{ $baseUrl }}/states"</code></pre>
                                </div>
                                <div>
                                    <h4 class="text-sm font-bold text-brand-navy dark:text-white">Response 200</h4>
                                    <pre class="mt-2.5 overflow-x-auto rounded-lg bg-app-code p-4 font-mono text-xs leading-relaxed text-slate-100 sm:text-sm"><code>{
  "data": [
    { "code": "JHR", "name": "Johor" },
    { "code": "SBH", "name": "Sabah" },
    { "code": "KUL", "name": "Wilayah Persekutuan Kuala Lumpur" }
  ]
}</code></pre>
                                </div>
                            </div>
                            <div class="flex justify-end border-t border-app-outline bg-app-surface-low/50 px-6 py-3.5">
                                <a href="{{ route('api.playground', ['endpoint' => 'states']) }}" class="inline-flex items-center gap-2 rounded-lg border border-app-outline bg-app-surface-card px-4 py-2 text-xs font-bold text-brand-red transition hover:bg-app-surface-low">
                                    Try in Playground →
                                </a>
                            </div>
                        </article>

                        {{-- GET /api/v1/holidays --}}
                        <article id="holidays" class="app-card scroll-mt-24 overflow-hidden">
                            <div class="border-b border-app-outline p-6">
                                <div class="flex flex-wrap items-center gap-3">
                                    <span class="rounded-md bg-emerald-100 px-2.5 py-1 font-mono text-xs font-bold text-emerald-800 dark:bg-emerald-400/15 dark:text-emerald-200">GET</span>
                                    <h3 class="font-mono text-lg font-bold text-brand-navy sm:text-xl dark:text-white">/api/v1/holidays</h3>
                                </div>
                                <p class="mt-2.5 text-sm text-app-copy-muted">Returns published public holidays for a required year, with optional state and source metadata filters.</p>
                            </div>
                            <div class="space-y-6 p-6">
                                <div class="overflow-x-auto rounded-lg border border-app-outline">
                                    <table class="app-table min-w-[640px]">
                                        <thead>
                                            <tr>
                                                <th>Parameter</th>
                                                <th>Required</th>
                                                <th>Allowed values</th>
                                                <th>Description</th>
                                            </tr>
                                        </thead>
                                        <tbody class="text-app-copy-muted">
                                            <tr><td class="font-mono font-semibold text-app-copy">year</td><td><span class="app-badge app-badge-red">Yes</span></td><td class="font-mono text-xs">2000..2100</td><td>Holiday year.</td></tr>
                                            <tr><td class="font-mono font-semibold text-app-copy">state</td><td>No</td><td class="font-mono text-xs">State code or FED</td><td>Filters records to one state or federal territory.</td></tr>
                                            <tr><td class="font-mono font-semibold text-app-copy">include_source</td><td>No</td><td class="font-mono text-xs">true, false, 1, 0</td><td>Includes official source metadata when truthy.</td></tr>
                                        </tbody>
                                    </table>
                                </div>

                                <div class="grid gap-6 lg:grid-cols-2">
                                    <div x-data="{ copied: false }">
                                        <div class="flex items-center justify-between">
                                            <h4 class="text-sm font-bold text-brand-navy dark:text-white">Request</h4>
                                            <button type="button" @click="navigator.clipboard.writeText(@js('curl "'.$baseUrl.'/holidays?year=2026&state=SBH&include_source=1"')); copied = true; setTimeout(() => copied = false, 2000)" class="cursor-pointer text-xs font-semibold text-app-copy-muted hover:text-brand-red" x-text="copied ? 'Copied' : 'Copy'">Copy</button>
                                        </div>
                                        <pre class="mt-2.5 overflow-x-auto rounded-lg bg-app-code p-4 font-mono text-xs leading-relaxed text-slate-100 sm:text-sm"><code>curl "{{ $baseUrl }}/holidays?year=2026&amp;state=SBH&amp;include_source=1"</code></pre>
                                    </div>
                                    <div>
                                        <h4 class="text-sm font-bold text-brand-navy dark:text-white">Response 200 <span class="text-xs font-normal text-app-copy-muted">(with state filter)</span></h4>
                                        <pre class="mt-2.5 overflow-x-auto rounded-lg bg-app-code p-4 font-mono text-xs leading-relaxed text-slate-100 sm:text-sm"><code>{
  "data": [
    {
      "name": "Pesta Kaamatan",
      "date": "2026-05-30",
      "day_name": "Saturday",
      "is_subject_to_change": false,
      "source": {
        "source_name": "JPM HKA 2026",
        "source_type": "federal_pdf",
        "source_url": "https://example.gov.my/hka2026.pdf",
        "year": 2026,
        "uploaded_at": "2026-05-19T08:00:00+08:00"
      }
    }
  ],
  "meta": {
    "year": 2026,
    "count": 1,
    "state": "SBH"
  }
}</code></pre>
                                        <p class="mt-2.5 text-xs text-app-copy-muted">Without the <code>state</code> filter, each item also includes a <code>state_codes</code> array.</p>
                                    </div>
                                </div>
                            </div>
                            <div class="flex justify-end border-t border-app-outline bg-app-surface-low/50 px-6 py-3.5">
                                <a href="{{ route('api.playground', ['endpoint' => 'holidays']) }}" class="inline-flex items-center gap-2 rounded-lg border border-app-outline bg-app-surface-card px-4 py-2 text-xs font-bold text-brand-red transition hover:bg-app-surface-low">
                                    Try in Playground →
                                </a>
                            </div>
                        </article>

                        {{-- GET /api/v1/holidays/check --}}
                        <article id="holiday-check" class="app-card scroll-mt-24 overflow-hidden">
                            <div class="border-b border-app-outline p-6">
                                <div class="flex flex-wrap items-center gap-3">
                                    <span class="rounded-md bg-emerald-100 px-2.5 py-1 font-mono text-xs font-bold text-emerald-800 dark:bg-emerald-400/15 dark:text-emerald-200">GET</span>
                                    <h3 class="font-mono text-lg font-bold text-brand-navy sm:text-xl dark:text-white">/api/v1/holidays/check</h3>
                                </div>
                                <p class="mt-2.5 text-sm text-app-copy-muted">Checks whether a specific date is a published public holiday, optionally scoped to a state.</p>
                            </div>
                            <div class="space-y-6 p-6">
                                <div class="overflow-x-auto rounded-lg border border-app-outline">
                                    <table class="app-table min-w-[580px]">
                                        <thead>
                                            <tr>
                                                <th>Parameter</th>
                                                <th>Required</th>
                                                <th>Allowed values</th>
                                                <th>Description</th>
                                            </tr>
                                        </thead>
                                        <tbody class="text-app-copy-muted">
                                            <tr><td class="font-mono font-semibold text-app-copy">date</td><td><span class="app-badge app-badge-red">Yes</span></td><td class="font-mono text-xs">YYYY-MM-DD</td><td>Date to check.</td></tr>
                                            <tr><td class="font-mono font-semibold text-app-copy">state</td><td>No</td><td class="font-mono text-xs">State code or FED</td><td>Limits the check to one state or federal territory.</td></tr>
                                        </tbody>
                                    </table>
                                </div>

                                <div class="grid gap-6 lg:grid-cols-2">
                                    <div x-data="{ copied: false }">
                                        <div class="flex items-center justify-between">
                                            <h4 class="text-sm font-bold text-brand-navy dark:text-white">Request</h4>
                                            <button type="button" @click="navigator.clipboard.writeText(@js('curl "'.$baseUrl.'/holidays/check?date=2026-05-30&state=SBH"')); copied = true; setTimeout(() => copied = false, 2000)" class="cursor-pointer text-xs font-semibold text-app-copy-muted hover:text-brand-red" x-text="copied ? 'Copied' : 'Copy'">Copy</button>
                                        </div>
                                        <pre class="mt-2.5 overflow-x-auto rounded-lg bg-app-code p-4 font-mono text-xs leading-relaxed text-slate-100 sm:text-sm"><code>curl "{{ $baseUrl }}/holidays/check?date=2026-05-30&amp;state=SBH"</code></pre>
                                    </div>
                                    <div>
                                        <h4 class="text-sm font-bold text-brand-navy dark:text-white">Response 200</h4>
                                        <pre class="mt-2.5 overflow-x-auto rounded-lg bg-app-code p-4 font-mono text-xs leading-relaxed text-slate-100 sm:text-sm"><code>{
  "date": "2026-05-30",
  "state_code": "SBH",
  "is_holiday": true,
  "holidays": [
    {
      "name": "Pesta Kaamatan",
      "state_codes": ["SBH"],
      "is_subject_to_change": false
    }
  ]
}</code></pre>
                                    </div>
                                </div>
                            </div>
                            <div class="flex justify-end border-t border-app-outline bg-app-surface-low/50 px-6 py-3.5">
                                <a href="{{ route('api.playground', ['endpoint' => 'holidays/check']) }}" class="inline-flex items-center gap-2 rounded-lg border border-app-outline bg-app-surface-card px-4 py-2 text-xs font-bold text-brand-red transition hover:bg-app-surface-low">
                                    Try in Playground →
                                </a>
                            </div>
                        </article>

                        {{-- GET /api/v1/school-holidays --}}
                        <article id="school-holidays" class="app-card scroll-mt-24 overflow-hidden">
                            <div class="border-b border-app-outline p-6">
                                <div class="flex flex-wrap items-center gap-3">
                                    <span class="rounded-md bg-emerald-100 px-2.5 py-1 font-mono text-xs font-bold text-emerald-800 dark:bg-emerald-400/15 dark:text-emerald-200">GET</span>
                                    <h3 class="font-mono text-lg font-bold text-brand-navy sm:text-xl dark:text-white">/api/v1/school-holidays</h3>
                                    <span class="app-badge app-badge-gold">KPM Calendar</span>
                                </div>
                                <p class="mt-2.5 text-sm text-app-copy-muted">Returns published school term breaks and extra festival days from the Ministry of Education (KPM) academic calendar. Served separately from public holidays.</p>
                            </div>
                            <div class="space-y-6 p-6">
                                <div class="overflow-x-auto rounded-lg border border-app-outline">
                                    <table class="app-table min-w-[640px]">
                                        <thead>
                                            <tr>
                                                <th>Parameter</th>
                                                <th>Required</th>
                                                <th>Allowed values</th>
                                                <th>Description</th>
                                            </tr>
                                        </thead>
                                        <tbody class="text-app-copy-muted">
                                            <tr><td class="font-mono font-semibold text-app-copy">year</td><td><span class="app-badge app-badge-red">Yes</span></td><td class="font-mono text-xs">2000..2100</td><td>KPM academic year.</td></tr>
                                            <tr><td class="font-mono font-semibold text-app-copy">state</td><td>No</td><td class="font-mono text-xs">State code</td><td>Filters records to one state or federal territory.</td></tr>
                                            <tr><td class="font-mono font-semibold text-app-copy">group</td><td>No</td><td class="font-mono text-xs">A, B</td><td>KPM group. Group A is Kedah, Kelantan, and Terengganu; Group B is all other states.</td></tr>
                                            <tr><td class="font-mono font-semibold text-app-copy">type</td><td>No</td><td class="font-mono text-xs">term_break, festival</td><td>Term breaks or extra festival days granted by KPM.</td></tr>
                                        </tbody>
                                    </table>
                                </div>

                                <div class="grid gap-6 lg:grid-cols-2">
                                    <div x-data="{ copied: false }">
                                        <div class="flex items-center justify-between">
                                            <h4 class="text-sm font-bold text-brand-navy dark:text-white">Request</h4>
                                            <button type="button" @click="navigator.clipboard.writeText(@js('curl "'.$baseUrl.'/school-holidays?year=2027&state=KDH&type=term_break"')); copied = true; setTimeout(() => copied = false, 2000)" class="cursor-pointer text-xs font-semibold text-app-copy-muted hover:text-brand-red" x-text="copied ? 'Copied' : 'Copy'">Copy</button>
                                        </div>
                                        <pre class="mt-2.5 overflow-x-auto rounded-lg bg-app-code p-4 font-mono text-xs leading-relaxed text-slate-100 sm:text-sm"><code>curl "{{ $baseUrl }}/school-holidays?year=2027&amp;state=KDH&amp;type=term_break"</code></pre>
                                    </div>
                                    <div>
                                        <h4 class="text-sm font-bold text-brand-navy dark:text-white">Response 200</h4>
                                        <pre class="mt-2.5 overflow-x-auto rounded-lg bg-app-code p-4 font-mono text-xs leading-relaxed text-slate-100 sm:text-sm"><code>{
  "data": [
    {
      "name": "Cuti Penggal 1",
      "type": "term_break",
      "group": "A",
      "start_date": "2027-03-05",
      "end_date": "2027-03-13",
      "duration_days": 9,
      "state_codes": ["KDH", "KTN", "TRG"],
      "source_url": "https://example.gov.my/kalendar-akademik-2027.pdf"
    }
  ],
  "meta": {
    "year": 2027,
    "count": 1,
    "state": "KDH",
    "type": "term_break"
  }
}</code></pre>
                                        <p class="mt-2.5 text-xs text-app-copy-muted">Example shortened to one record. <code>end_date</code> is inclusive.</p>
                                    </div>
                                </div>
                            </div>
                            <div class="flex justify-end border-t border-app-outline bg-app-surface-low/50 px-6 py-3.5">
                                <a href="{{ route('api.playground', ['endpoint' => 'school-holidays']) }}" class="inline-flex items-center gap-2 rounded-lg border border-app-outline bg-app-surface-card px-4 py-2 text-xs font-bold text-brand-red transition hover:bg-app-surface-low">
                                    Try in Playground →
                                </a>
                            </div>
                        </article>

                        {{-- GET /api/v1/school-holidays/check --}}
                        <article id="school-holiday-check" class="app-card scroll-mt-24 overflow-hidden">
                            <div class="border-b border-app-outline p-6">
                                <div class="flex flex-wrap items-center gap-3">
                                    <span class="rounded-md bg-emerald-100 px-2.5 py-1 font-mono text-xs font-bold text-emerald-800 dark:bg-emerald-400/15 dark:text-emerald-200">GET</span>
                                    <h3 class="font-mono text-lg font-bold text-brand-navy sm:text-xl dark:text-white">/api/v1/school-holidays/check</h3>
                                    <span class="app-badge app-badge-gold">KPM Calendar</span>
                                </div>
                                <p class="mt-2.5 text-sm text-app-copy-muted">Checks whether a date falls inside a published school holiday, optionally scoped to a state. Ordinary weekends and public holidays are not counted.</p>
                            </div>
                            <div class="space-y-6 p-6">
                                <div class="overflow-x-auto rounded-lg border border-app-outline">
                                    <table class="app-table min-w-[580px]">
                                        <thead>
                                            <tr>
                                                <th>Parameter</th>
                                                <th>Required</th>
                                                <th>Allowed values</th>
                                                <th>Description</th>
                                            </tr>
                                        </thead>
                                        <tbody class="text-app-copy-muted">
                                            <tr><td class="font-mono font-semibold text-app-copy">date</td><td><span class="app-badge app-badge-red">Yes</span></td><td class="font-mono text-xs">YYYY-MM-DD</td><td>Date to check.</td></tr>
                                            <tr><td class="font-mono font-semibold text-app-copy">state</td><td>No</td><td class="font-mono text-xs">State code</td><td>Limits the check to one state or federal territory.</td></tr>
                                        </tbody>
                                    </table>
                                </div>

                                <div class="grid gap-6 lg:grid-cols-2">
                                    <div x-data="{ copied: false }">
                                        <div class="flex items-center justify-between">
                                            <h4 class="text-sm font-bold text-brand-navy dark:text-white">Request</h4>
                                            <button type="button" @click="navigator.clipboard.writeText(@js('curl "'.$baseUrl.'/school-holidays/check?date=2027-03-08&state=SGR"')); copied = true; setTimeout(() => copied = false, 2000)" class="cursor-pointer text-xs font-semibold text-app-copy-muted hover:text-brand-red" x-text="copied ? 'Copied' : 'Copy'">Copy</button>
                                        </div>
                                        <pre class="mt-2.5 overflow-x-auto rounded-lg bg-app-code p-4 font-mono text-xs leading-relaxed text-slate-100 sm:text-sm"><code>curl "{{ $baseUrl }}/school-holidays/check?date=2027-03-08&amp;state=SGR"</code></pre>
                                    </div>
                                    <div>
                                        <h4 class="text-sm font-bold text-brand-navy dark:text-white">Response 200</h4>
                                        <pre class="mt-2.5 overflow-x-auto rounded-lg bg-app-code p-4 font-mono text-xs leading-relaxed text-slate-100 sm:text-sm"><code>{
  "date": "2027-03-08",
  "state_code": "SGR",
  "is_school_holiday": true,
  "school_holidays": [
    {
      "name": "Cuti Penggal 1",
      "type": "term_break",
      "group": "B",
      "start_date": "2027-03-06",
      "end_date": "2027-03-14",
      "duration_days": 9,
      "state_codes": ["JHR", "MLK", "NSN", "PHG", "PRK", "PLS", "PNG", "SBH", "SWK", "SGR", "KUL", "LBN", "PJY"],
      "source_url": "https://example.gov.my/kalendar-akademik-2027.pdf"
    }
  ]
}</code></pre>
                                    </div>
                                </div>
                            </div>
                            <div class="flex justify-end border-t border-app-outline bg-app-surface-low/50 px-6 py-3.5">
                                <a href="{{ route('api.playground', ['endpoint' => 'school-holidays/check']) }}" class="inline-flex items-center gap-2 rounded-lg border border-app-outline bg-app-surface-card px-4 py-2 text-xs font-bold text-brand-red transition hover:bg-app-surface-low">
                                    Try in Playground →
                                </a>
                            </div>
                        </article>
                    </section>

                    {{-- Supported Regions & KPM Groups --}}
                    <section id="state-codes" class="scroll-mt-24 space-y-5">
                        <div>
                            <p class="app-label text-brand-red">State Codes</p>
                            <h2 class="mt-2 text-2xl font-extrabold tracking-tight text-brand-navy dark:text-white">Supported regions</h2>
                            <p class="mt-2 text-sm text-app-copy-muted">
                                Use these codes in the <code>state</code> query parameter. Public holiday endpoints also accept <code>FED</code> for federal-only queries. KPM Group A states share Friday–Saturday weekends; Group B states share Saturday–Sunday weekends.
                            </p>
                        </div>

                        <div class="app-card overflow-hidden">
                            <div class="grid divide-y divide-app-outline md:grid-cols-2 md:divide-x md:divide-y-0">
                                @foreach (array_chunk($stateCodes, 8) as $chunk)
                                    <div class="divide-y divide-app-outline">
                                        @foreach ($chunk as $state)
                                            <div class="flex items-center justify-between gap-3 px-5 py-3 text-sm">
                                                <span class="text-app-copy">{{ $state['name'] }}</span>
                                                <div class="flex items-center gap-2">
                                                    <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $state['group'] === 'A' ? 'bg-amber-500/15 text-amber-800 dark:text-amber-300' : 'bg-app-surface-low text-app-copy-muted' }}">
                                                        Group {{ $state['group'] }}
                                                    </span>
                                                    <code class="rounded-md bg-app-surface-low px-2 py-1 font-mono text-xs font-bold text-brand-navy dark:bg-white/5 dark:text-white">{{ $state['code'] }}</code>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </section>

                    {{-- Rate Limiting --}}
                    <section id="rate-limiting" class="scroll-mt-24 space-y-4">
                        <div>
                            <p class="app-label text-brand-red">Limits</p>
                            <h2 class="mt-2 text-2xl font-extrabold tracking-tight text-brand-navy dark:text-white">Rate Limiting</h2>
                            <p class="mt-2 text-sm leading-relaxed text-app-copy-muted">
                                All public v1 endpoints are rate limited to <strong>300 requests per minute per client IP</strong>. When exceeded, the API responds with HTTP <code>429 Too Many Requests</code>, a <code>Retry-After</code> header, and the standard JSON error envelope.
                            </p>
                        </div>

                        <pre class="overflow-x-auto rounded-xl bg-app-code p-4 font-mono text-xs leading-relaxed text-slate-100 sm:text-sm"><code>{
  "error": {
    "code": "TOO_MANY_REQUESTS",
    "message": "Too many requests.",
    "details": null
  }
}</code></pre>
                    </section>

                    {{-- Errors --}}
                    <section id="errors" class="scroll-mt-24 space-y-5">
                        <div>
                            <p class="app-label text-brand-red">Errors</p>
                            <h2 class="mt-2 text-2xl font-extrabold tracking-tight text-brand-navy dark:text-white">Response format</h2>
                            <p class="mt-2 text-sm text-app-copy-muted">Validation, rate-limit, and routing errors all use the same predictable JSON envelope.</p>
                        </div>

                        <pre class="overflow-x-auto rounded-xl bg-app-code p-4 font-mono text-xs leading-relaxed text-slate-100 sm:text-sm"><code>{
  "error": {
    "code": "VALIDATION_ERROR",
    "message": "The given data was invalid.",
    "details": {
      "year": ["The year field is required."]
    }
  },
  "errors": {
    "year": ["The year field is required."]
  }
}</code></pre>

                        <div class="app-card overflow-hidden">
                            <div class="overflow-x-auto">
                                <table class="app-table min-w-[520px]">
                                    <thead>
                                        <tr>
                                            <th>Code</th>
                                            <th>HTTP</th>
                                            <th>Meaning</th>
                                        </tr>
                                    </thead>
                                    <tbody class="text-app-copy-muted">
                                        <tr><td class="font-mono font-semibold text-app-copy">VALIDATION_ERROR</td><td>422</td><td>Request parameters failed validation.</td></tr>
                                        <tr><td class="font-mono font-semibold text-app-copy">NOT_FOUND</td><td>404</td><td>Endpoint or resource was not found.</td></tr>
                                        <tr><td class="font-mono font-semibold text-app-copy">METHOD_NOT_ALLOWED</td><td>405</td><td>HTTP method is not supported for the endpoint.</td></tr>
                                        <tr><td class="font-mono font-semibold text-app-copy">TOO_MANY_REQUESTS</td><td>429</td><td>Client IP exceeded 300 requests per minute. Check <code>Retry-After</code>.</td></tr>
                                        <tr><td class="font-mono font-semibold text-app-copy">SERVER_ERROR</td><td>500</td><td>An unexpected server error occurred.</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </section>
                </div>
            </div>
        </main>

        @include('partials.public-footer')

        @fluxScripts
    </body>
</html>
