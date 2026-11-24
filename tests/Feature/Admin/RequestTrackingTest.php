<?php

use App\Livewire\Admin\AnalyticsDashboard;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;

test('web requests are not tracked', function () {
    expect(DB::table('analytics_daily_requests')->count())->toBe(0);

    $this->get('/')->assertSuccessful();

    expect(DB::table('analytics_daily_requests')->count())->toBe(0);
});

test('api requests increment one daily row with one analytics query each', function () {
    $this->travelTo(now()->setDate(2026, 11, 24)->startOfDay());

    $analyticsQueries = [];
    DB::listen(function ($query) use (&$analyticsQueries): void {
        if (str_contains($query->sql, 'analytics_daily_requests')) {
            $analyticsQueries[] = $query->sql;
        }
    });

    $this->get('/api/v1/states')->assertSuccessful();
    $this->get('/api/v1/states')->assertSuccessful();

    expect($analyticsQueries)->toHaveCount(2);
    $this->assertDatabaseCount('analytics_daily_requests', 1);
    $this->assertDatabaseCount('request_logs', 0);
    $this->assertDatabaseHas('analytics_daily_requests', [
        'stat_date' => '2026-11-24',
        'live_api_requests' => 2,
    ]);

    $this->travel(1)->day();
    $this->get('/api/v1/states')->assertSuccessful();
    $this->assertDatabaseHas('analytics_daily_requests', [
        'stat_date' => '2026-11-25',
        'live_api_requests' => 1,
    ]);
});

test('api not found requests are tracked', function () {
    $this->getJson('/api/v1/does-not-exist')->assertNotFound();

    $this->assertDatabaseHas('analytics_daily_requests', ['live_api_requests' => 1]);
});

test('analytics database failures are reported and the api still answers', function () {
    Exceptions::fake();
    Schema::drop('analytics_daily_requests');

    $this->getJson('/api/v1/states')
        ->assertSuccessful()
        ->assertJsonStructure(['data']);

    Exceptions::assertReported(QueryException::class);
});

test('non-api pages and non-200 api responses are not tracked', function () {
    $this->get('/api/docs')->assertSuccessful();
    $this->getJson('/api/v1/holidays?year=not-a-year')->assertUnprocessable();

    expect(DB::table('analytics_daily_requests')->count())->toBe(0);
});

test('admin requests are not tracked', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->get('/admin/sources')
        ->assertStatus(200);

    expect(DB::table('analytics_daily_requests')->count())->toBe(0);
});

test('excluded paths and assets are not tracked', function () {
    $this->get('/livewire/livewire.js');
    $this->get('/css/app.css');
    $this->get('/up');

    expect(DB::table('analytics_daily_requests')->count())->toBe(0);
});

test('guests are redirected away from analytics dashboard', function () {
    $this->get('/admin/analytics')
        ->assertRedirect(route('login'));
});

test('admins can view daily monthly yearly and all-time recorded traffic', function () {
    $this->travelTo(now()->setDate(2026, 11, 24)->startOfDay());
    $admin = User::factory()->create(['role' => 'admin']);

    DB::table('analytics_daily_requests')->insert([
        ['stat_date' => '2023-04-01', 'live_api_requests' => 0, 'historical_requests' => 10, 'historical_api_requests' => 8],
        ['stat_date' => '2025-09-12', 'live_api_requests' => 0, 'historical_requests' => 7, 'historical_api_requests' => 5],
        ['stat_date' => '2026-01-01', 'live_api_requests' => 0, 'historical_requests' => 4, 'historical_api_requests' => 0],
        ['stat_date' => '2026-11-02', 'live_api_requests' => 3, 'historical_requests' => 0, 'historical_api_requests' => 0],
        ['stat_date' => '2026-11-24', 'live_api_requests' => 2, 'historical_requests' => 0, 'historical_api_requests' => 0],
    ]);

    $this->actingAs($admin)->get('/admin/analytics')->assertSuccessful();

    Livewire::actingAs($admin)
        ->test(AnalyticsDashboard::class)
        ->assertSee('Application Analytics')
        ->assertSee('Download poster')
        ->assertSee('data-analytics-poster', false)
        ->assertSee('surpassed 1 million cumulative requests')
        ->set('timeframe', 'today')
        ->assertViewHas('chartData', ['2026-11-24' => 2])
        ->assertViewHas('lifetimeApiRequests', 18)
        ->set('timeframe', 'month')
        ->assertViewHas('apiRequests', 5)
        ->assertViewHas('chartData', fn (array $chart): bool => $chart['2026-11-02'] === 3 && $chart['2026-11-03'] === null)
        ->set('timeframe', 'year')
        ->assertViewHas('totalRequests', 9)
        ->assertViewHas('chartData', fn (array $chart): bool => $chart['2026-01'] === null && $chart['2026-11'] === 5)
        ->set('timeframe', 'all')
        ->assertViewHas('totalRequests', 26)
        ->assertViewHas('apiRequests', 18)
        ->assertViewHas('chartData', [2023 => 8, 2024 => null, 2025 => 5, 2026 => 5])
        ->call('openCustomRange')
        ->assertSet('isCustomRangeOpen', true)
        ->set('customStartDate', '2025-09-01')
        ->set('customEndDate', '2025-09-30')
        ->call('applyCustomRange')
        ->assertHasNoErrors()
        ->assertSet('isCustomRangeOpen', false)
        ->assertViewHas('totalRequests', 7)
        ->assertViewHas('apiRequests', 5)
        ->assertViewHas('lifetimeApiRequests', 18);
});

test('an unrecorded day displays an unavailable count instead of zero', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    Livewire::actingAs($admin)
        ->test(AnalyticsDashboard::class)
        ->set('timeframe', 'today')
        ->assertViewHas('apiRequests', null)
        ->assertViewHas('chartData', [now()->toDateString() => null])
        ->assertSee('Unavailable');
});

test('custom analytics time range requires the start date to precede the end date', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    Livewire::actingAs($admin)
        ->test(AnalyticsDashboard::class)
        ->set('customStartDate', '2026-08-02')
        ->set('customEndDate', '2026-08-01')
        ->call('applyCustomRange')
        ->assertHasErrors(['customStartDate', 'customEndDate'])
        ->assertSet('timeframe', '7days');
});
