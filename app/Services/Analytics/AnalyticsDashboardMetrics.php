<?php

namespace App\Services\Analytics;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AnalyticsDashboardMetrics
{
    /**
     * @return array{totalRequests: ?int, apiRequests: ?int, lifetimeApiRequests: ?int, chartData: array<string, ?int>}
     */
    public function snapshot(?CarbonInterface $start, CarbonInterface $end, string $granularity): array
    {
        $days = DB::table('analytics_daily_requests')
            ->where('stat_date', '<=', now()->toDateString())
            ->orderBy('stat_date')
            ->get();

        $lifetimeApiRequests = null;
        $totalRequests = null;
        $apiRequests = null;
        $recorded = [];

        $startDate = $start?->toDateString();
        $endDate = $end->toDateString();

        foreach ($days as $day) {
            $apiCount = (int) $day->live_api_requests + (int) $day->historical_api_requests;
            if ($apiCount > 0) {
                $lifetimeApiRequests += $apiCount;
            }

            if (($startDate && $day->stat_date < $startDate) || $day->stat_date > $endDate) {
                continue;
            }

            $totalRequests += (int) $day->live_api_requests + (int) $day->historical_requests;
            if ($apiCount > 0) {
                $apiRequests += $apiCount;
                $bucket = $this->bucket(Carbon::parse($day->stat_date), $granularity);
                $recorded[$bucket] = ($recorded[$bucket] ?? 0) + $apiCount;
            }
        }

        $chartData = [];
        if ($start || $days->isNotEmpty()) {
            $cursor = $start?->copy() ?? Carbon::parse($days->first()->stat_date);
            $cursor = match ($granularity) {
                'year' => $cursor->startOfYear(),
                'month' => $cursor->startOfMonth(),
                default => $cursor,
            };

            while ($cursor->lte($end)) {
                $bucket = $this->bucket($cursor, $granularity);
                $chartData[$bucket] = $recorded[$bucket] ?? null;
                $cursor = match ($granularity) {
                    'year' => $cursor->addYear(),
                    'month' => $cursor->addMonth(),
                    default => $cursor->addDay(),
                };
            }
        }

        return compact('totalRequests', 'apiRequests', 'lifetimeApiRequests', 'chartData');
    }

    private function bucket(CarbonInterface $date, string $granularity): string
    {
        return $date->format(match ($granularity) {
            'year' => 'Y',
            'month' => 'Y-m',
            default => 'Y-m-d',
        });
    }
}
