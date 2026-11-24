<?php

use App\Services\Analytics\AnalyticsDashboardMetrics;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

test('an empty traffic history has unavailable totals and no yearly chart buckets', function () {
    DB::shouldReceive('table->where->orderBy->get')->once()->andReturn(collect());

    $snapshot = (new AnalyticsDashboardMetrics)->snapshot(null, Carbon::parse('2026-11-24'), 'year');

    expect($snapshot)->toBe([
        'totalRequests' => null,
        'apiRequests' => null,
        'lifetimeApiRequests' => null,
        'chartData' => [],
    ]);
});
