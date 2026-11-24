<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

test('historical import reconciles overlap and preserves raw-only and rollup-only days', function () {
    insertLegacyTraffic('2026-07-01 00:00:00', 'api');
    insertLegacyTraffic('2026-07-02 23:59:59', 'api');
    insertLegacyTraffic('2026-07-02 00:00:00', 'api');
    insertLegacyTraffic('2026-07-02 12:00:00', 'web');

    DB::table('analytics_daily_route_stats')->insert([
        ['stat_date' => '2026-07-02', 'route_type' => 'all', 'request_count' => 3],
        ['stat_date' => '2026-07-02', 'route_type' => 'api', 'request_count' => 3],
        ['stat_date' => '2026-07-03', 'route_type' => 'all', 'request_count' => 7],
        ['stat_date' => '2026-07-03', 'route_type' => 'api', 'request_count' => 6],
        ['stat_date' => '2026-07-04', 'route_type' => 'all', 'request_count' => 0],
    ]);

    DB::table('analytics_daily_requests')->insert(['stat_date' => '2026-07-02', 'live_api_requests' => 5]);

    foreach ([1, 2] as $attempt) {
        $this->artisan('analytics:import-history')
            ->expectsOutput('Verified 3 historical days, 12 recorded requests (10 API), from 4 surviving raw logs and 5 route rollup rows.')
            ->assertSuccessful();

        $this->assertDatabaseCount('analytics_daily_requests', 3);
        $this->assertDatabaseHas('analytics_daily_requests', [
            'stat_date' => '2026-07-01',
            'historical_requests' => 1,
            'historical_api_requests' => 1,
        ]);
        $this->assertDatabaseHas('analytics_daily_requests', [
            'stat_date' => '2026-07-02',
            'live_api_requests' => 5,
            'historical_requests' => 4,
            'historical_api_requests' => 3,
        ]);
        $this->assertDatabaseHas('analytics_daily_requests', [
            'stat_date' => '2026-07-03',
            'historical_requests' => 7,
            'historical_api_requests' => 6,
        ]);
    }

    $this->assertDatabaseCount('request_logs', 4);
    $this->assertDatabaseCount('analytics_daily_route_stats', 5);
});

test('legacy cleanup requires verified historical counts even when live counts exist', function () {
    insertLegacyTraffic('2026-07-01 12:00:00', 'api');
    DB::table('analytics_daily_requests')->insert(['stat_date' => '2026-07-01', 'live_api_requests' => 5]);

    $this->artisan('analytics:import-history', ['--drop-legacy' => true])->assertFailed();
    $this->assertDatabaseCount('request_logs', 1);

    $this->artisan('analytics:import-history')->assertSuccessful();
    $this->artisan('analytics:import-history', ['--drop-legacy' => true])->assertSuccessful();

    expect(Schema::hasTable('request_logs'))->toBeFalse()
        ->and(Schema::hasTable('analytics_daily_route_stats'))->toBeFalse()
        ->and(Schema::hasTable('analytics_daily_path_stats'))->toBeFalse()
        ->and(Schema::hasTable('analytics_daily_visitor_stats'))->toBeFalse();

    $this->artisan('analytics:import-history')->assertSuccessful();
    $this->artisan('analytics:import-history', ['--drop-legacy' => true])->assertSuccessful();
    $this->assertDatabaseHas('analytics_daily_requests', [
        'stat_date' => '2026-07-01',
        'historical_requests' => 1,
        'historical_api_requests' => 1,
        'live_api_requests' => 5,
    ]);
});

test('legacy cleanup can resume after some tables have been removed', function () {
    insertLegacyTraffic('2026-07-01 12:00:00', 'api');
    insertLegacyTraffic('2026-07-01 12:00:01', 'api');
    DB::table('analytics_daily_route_stats')->insert([
        'stat_date' => '2026-07-01', 'route_type' => 'api', 'request_count' => 1,
    ]);

    $this->artisan('analytics:import-history')->assertSuccessful();
    Schema::drop('request_logs');
    $this->artisan('analytics:import-history', ['--drop-legacy' => true])->assertSuccessful();

    expect(Schema::hasTable('analytics_daily_route_stats'))->toBeFalse();
    $this->assertDatabaseHas('analytics_daily_requests', ['historical_api_requests' => 2]);
});

test('cleanup refuses to drop legacy data changed after the import', function () {
    insertLegacyTraffic('2026-07-01 12:00:00', 'api');
    $this->artisan('analytics:import-history')->assertSuccessful();

    insertLegacyTraffic('2026-07-01 12:00:01', 'api');
    $this->artisan('analytics:import-history', ['--drop-legacy' => true])->assertFailed();
    $this->assertDatabaseCount('request_logs', 2);
});

function insertLegacyTraffic(string $createdAt, string $routeType): void
{
    DB::table('request_logs')->insert([
        'created_at' => $createdAt,
        'method' => 'GET',
        'path' => '/example',
        'full_url' => '/example',
        'status_code' => 200,
        'route_type' => $routeType,
    ]);
}
