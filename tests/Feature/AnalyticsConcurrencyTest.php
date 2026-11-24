<?php

use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;

test('concurrent database connections keep every increment for the same date', function () {
    $database = tempnam(sys_get_temp_dir(), 'daily-traffic-');
    $connection = 'traffic_concurrency';
    $sqlite = [
        ...config('database.connections.sqlite'),
        'url' => null,
        'database' => $database,
        'busy_timeout' => 10000,
    ];

    config(["database.connections.{$connection}" => $sqlite]);
    $defaultConnection = DB::getDefaultConnection();
    $workers = [];

    try {
        DB::setDefaultConnection($connection);
        $migration = require database_path('migrations/2026_11_24_025223_create_analytics_daily_requests_table.php');
        $migration->up();
        DB::setDefaultConnection($defaultConnection);

        $workerCode = <<<'WORKER'
            require 'vendor/autoload.php';
            $app = require 'bootstrap/app.php';
            $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

            config([
                'analytics.enabled' => true,
                'database.default' => 'sqlite',
                'database.connections.sqlite.url' => null,
                'database.connections.sqlite.database' => $argv[1],
                'database.connections.sqlite.busy_timeout' => 10000,
            ]);

            Illuminate\Support\Carbon::setTestNow('2026-11-24 12:00:00');

            $middleware = new App\Http\Middleware\TrackRequests;
            $request = Illuminate\Http\Request::create('/api/v1/unknown');
            $response = new Symfony\Component\HttpFoundation\Response('', 404);

            for ($i = 0; $i < 100; $i++) {
                $middleware->terminate($request, $response);
            }
            WORKER;

        for ($worker = 0; $worker < 4; $worker++) {
            $process = new Process([PHP_BINARY, '-r', $workerCode, $database], base_path());
            $process->start();
            $workers[] = $process;
        }

        foreach ($workers as $process) {
            expect($process->wait())->toBe(0);
        }

        $day = DB::connection($connection)->table('analytics_daily_requests')->sole();
        expect($day->stat_date)->toBe('2026-11-24')
            ->and($day->live_api_requests)->toBe(400);
    } finally {
        foreach ($workers as $process) {
            $process->stop();
        }
        DB::setDefaultConnection($defaultConnection);
        DB::purge($connection);
        unlink($database);
    }
});
