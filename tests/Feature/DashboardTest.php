<?php

use App\Models\AuditLog;
use App\Models\Holiday;
use App\Models\HolidayImportBatch;
use App\Models\HolidaySource;
use App\Models\User;
use Illuminate\Support\Facades\DB;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response
        ->assertOk()
        ->assertSee('API traffic')
        ->assertSee('bg-(--office-sidebar)')
        ->assertSee('lg:transition-[width,padding-inline]!')->assertSee('motion-reduce:transition-none!')
        ->assertSee('overflow-clip bg-app-surface')->assertSee('lg:rounded-xl')
        ->assertSee('aria-[current=page]:bg-accent')
        ->assertSee('data-checked:bg-accent/10!')->assertSee('group-focus:text-accent-content')
        ->assertSee('No API counts available')
        ->assertDontSee('stroke-dasharray="0 0"', false)
        ->assertDontSee('Upcoming holidays')
        ->assertSee('Search pages')
        ->assertSeeHtml('aria-keyshortcuts="Control+k Meta+k"')
        ->assertSeeHtml('x-on:keydown.down.prevent="move(1)"')
        ->assertSeeHtml("\$flux.appearance === 'system'")
        ->assertDontSee('⌘ K / Ctrl K')
        ->assertSee('Malaysia Holiday API')
        ->assertSee('min-h-14 shrink-0 items-center border-b')
        ->assertSee('rounded-sm! border border-app-outline')
        ->assertSee('rounded-sm! bg-zinc-200')
        ->assertSee('border-t border-app-outline pt-2')
        ->assertSee('aria-controls="nav-1"', false)
        ->assertSee('Upload your first source')
        ->assertDontSee('All systems operational');
});

test('dashboard shows publication share, recent imports and audit activity', function () {
    $this->travelTo(now()->setDate(2026, 4, 10));
    $source = HolidaySource::create(['year' => 2026, 'source_name' => 'Federal calendar', 'source_type' => 'federal_pdf']);
    $batch = HolidayImportBatch::create(['year' => 2026, 'holiday_source_id' => $source->id, 'status' => 'review_required', 'valid_rows' => 24, 'total_rows' => 30]);
    foreach (['published', 'draft'] as $status) {
        Holiday::create(['year' => 2026, 'date' => '2026-05-01', 'name' => $status === 'published' ? 'Labour Day' : 'Draft holiday', 'day_name' => 'Friday', 'scope' => 'federal', 'type' => 'federal', 'status' => $status]);
    }

    $admin = User::factory()->create();
    AuditLog::create(['actor_id' => $admin->id, 'action' => 'holiday_updated', 'entity_type' => 'holiday', 'entity_id' => 42]);
    $this->actingAs($admin)->get(route('dashboard'))->assertOk()
        ->assertSee('Publication status')->assertSee('50%')->assertSee('Holiday updated')
        ->assertSee('stroke-dasharray="1 2"', false)->assertSee('stroke-dashoffset="-1"', false)
        ->assertSee('Federal calendar')->assertSee('24/30')
        ->assertSee('Review required')->assertSee(route('admin.batches.show', $batch));
});

test('dashboard limits API counts to the selected reporting period', function () {
    $this->travelTo(now('UTC')->setDate(2026, 4, 10)->setTime(12, 0));
    DB::table('analytics_daily_requests')->insert([
        ['stat_date' => '2026-04-10', 'live_api_requests' => 1234],
        ['stat_date' => '2026-03-25', 'live_api_requests' => 500],
    ]);
    $this->actingAs(User::factory()->create());
    $this->get(route('dashboard'))->assertOk()->assertSee('1,234')->assertDontSee('1,734');
    $this->get(route('dashboard', ['period' => 30]))->assertOk()->assertSee('1,734');
    $this->get(route('dashboard', ['period' => 'invalid']))->assertOk()->assertSee('1,234');
});
