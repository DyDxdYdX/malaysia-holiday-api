<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

#[Signature('analytics:import-history {--drop-legacy : Verify the existing import, then drop the legacy analytics tables}')]
#[Description('Import and verify daily request totals from the legacy analytics tables.')]
class ImportTrafficHistory extends Command
{
    public function handle(): int
    {
        if (! Schema::hasTable('analytics_daily_requests')) {
            $this->error('Run the database migrations before importing or removing legacy analytics.');

            return self::FAILURE;
        }

        $hasRawLogs = Schema::hasTable('request_logs');
        $hasRollups = Schema::hasTable('analytics_daily_route_stats');
        $dropLegacy = (bool) $this->option('drop-legacy');

        if (! $dropLegacy && ! $hasRawLogs && ! $hasRollups) {
            $this->info('Legacy traffic sources have already been removed.');

            return self::SUCCESS;
        }

        if (! $dropLegacy && $hasRawLogs !== $hasRollups) {
            $this->error('One legacy traffic source is missing. Existing imported totals were left intact.');

            return self::FAILURE;
        }

        $rawLogs = $hasRawLogs
            ? DB::table('request_logs')->useWritePdo()
                ->selectRaw('DATE(created_at) as stat_date, route_type, COUNT(*) as request_count')
                ->groupByRaw('DATE(created_at), route_type')
                ->get()
            : collect();

        $rollups = $hasRollups
            ? DB::table('analytics_daily_route_stats')->useWritePdo()
                ->get(['stat_date', 'route_type', 'request_count'])
            : collect();

        $days = [];
        foreach ($rawLogs->concat($rollups) as $row) {
            $days[$row->stat_date][$row->route_type] = max(
                $days[$row->stat_date][$row->route_type] ?? 0,
                (int) $row->request_count,
            );
        }

        $expected = [];
        foreach ($days as $date => $routes) {
            $rolledUpTotal = $routes['all'] ?? 0;
            unset($routes['all']);
            $total = max($rolledUpTotal, array_sum($routes));

            if ($total > 0) {
                $expected[$date] = [
                    'stat_date' => $date,
                    'historical_requests' => $total,
                    'historical_api_requests' => $routes['api'] ?? 0,
                ];
            }
        }

        try {
            DB::transaction(function () use ($expected, $dropLegacy, $hasRawLogs, $hasRollups): void {
                foreach (array_chunk($expected, 200, preserve_keys: true) as $batch) {
                    if (! $dropLegacy) {
                        DB::table('analytics_daily_requests')->upsert(
                            array_values($batch),
                            ['stat_date'],
                            ['historical_requests', 'historical_api_requests'],
                        );
                    }

                    $this->verify($batch, allowPartialSources: ! ($hasRawLogs && $hasRollups));
                }
            }, attempts: 3);
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info(sprintf(
            'Verified %d historical days, %d recorded requests (%d API), from %d surviving raw logs and %d route rollup rows.',
            count($expected),
            array_sum(array_column($expected, 'historical_requests')),
            array_sum(array_column($expected, 'historical_api_requests')),
            $rawLogs->sum('request_count'),
            $rollups->count(),
        ));

        if ($dropLegacy) {
            Schema::dropIfExists('analytics_daily_path_stats');
            Schema::dropIfExists('analytics_daily_visitor_stats');
            Schema::dropIfExists('request_logs');
            Schema::dropIfExists('analytics_daily_route_stats');

            $this->info('Legacy analytics tables removed.');
        }

        return self::SUCCESS;
    }

    /**
     * @param  array<string, array{stat_date: string, historical_requests: int, historical_api_requests: int}>  $expected
     */
    private function verify(array $expected, bool $allowPartialSources): void
    {
        $stored = DB::table('analytics_daily_requests')->useWritePdo()
            ->whereIn('stat_date', array_keys($expected))
            ->get(['stat_date', 'historical_requests', 'historical_api_requests'])
            ->keyBy('stat_date');

        foreach ($expected as $date => $counts) {
            foreach (['historical_requests', 'historical_api_requests'] as $column) {
                $actual = (int) ($stored->get($date)->{$column} ?? 0);
                if ($actual < $counts[$column] || (! $allowPartialSources && $actual !== $counts[$column])) {
                    throw new RuntimeException("Historical traffic verification failed for {$date}. Run analytics:import-history and review its output before cleanup.");
                }
            }
        }
    }
}
