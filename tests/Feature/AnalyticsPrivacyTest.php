<?php

use App\Models\AuditLog;
use Illuminate\Support\Facades\DB;

test('traffic counts require no visitor secret and store no per-request data', function () {
    $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.10'])
        ->withHeader('User-Agent', 'Analytics privacy test')
        ->getJson('/api/v1/states?utm_source=private-marker')
        ->assertSuccessful();

    $this->assertDatabaseCount('request_logs', 0);
    $this->assertDatabaseCount('analytics_daily_visitor_stats', 0);
    expect((array) DB::table('analytics_daily_requests')->sole())->toEqual([
        'stat_date' => now()->toDateString(),
        'live_api_requests' => 1,
        'historical_requests' => 0,
        'historical_api_requests' => 0,
    ]);
});

test('audit logs are not pruned unless explicitly enabled', function () {
    $auditLog = (new AuditLog([
        'action' => 'source_uploaded',
        'entity_type' => 'holiday_source',
        'entity_id' => 1,
        'ip_address' => '198.51.100.10',
        'user_agent' => 'Pest',
    ]))->forceFill(['created_at' => now()->subYears(2)]);
    $auditLog->save();

    $this->artisan('audit:prune')
        ->expectsOutput('Audit log pruning is disabled.')
        ->assertSuccessful();

    $this->assertModelExists($auditLog);

    config(['analytics.audit_log_pruning_enabled' => true]);
    DB::table('analytics_daily_requests')->insert(['stat_date' => '2020-01-01', 'live_api_requests' => 1]);

    $this->artisan('audit:prune', ['--dry-run' => true])
        ->expectsOutput('Audit logs that would be deleted: 1')
        ->assertSuccessful();
    $this->assertModelExists($auditLog);

    $this->artisan('audit:prune')
        ->expectsOutput('Audit logs deleted: 1')
        ->assertSuccessful();
    $this->assertModelMissing($auditLog);
    $this->assertDatabaseHas('analytics_daily_requests', ['stat_date' => '2020-01-01', 'live_api_requests' => 1]);
});
