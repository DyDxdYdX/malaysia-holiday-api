<?php

namespace App\Services\Analytics;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AnalyticsDashboardMetrics
{
    /** @return array{requests: ?int, average: ?float, latency: ?float, errorRate: ?float, samples: int, endpoints: array<string,int>, codes: array<int,int>, first: ?string, last: ?string, peakDay: ?string, peakCount: ?int, days: int} */
    public function performance(?CarbonInterface $start, CarbonInterface $end): array
    {
        $daily = DB::table('analytics_daily_requests')
            ->when($start, fn ($query) => $query->where('stat_date', '>=', $start->toDateString()))
            ->where('stat_date', '<=', $end->toDateString())
            ->orderBy('stat_date')->get();
        $counts = $daily->mapWithKeys(fn ($day) => [$day->stat_date => $day->live_api_requests + $day->historical_api_requests])->filter();
        $rows = DB::table('analytics_api_responses')
            ->when($start, fn ($query) => $query->where('stat_date', '>=', $start->toDateString()))
            ->where('stat_date', '<=', $end->toDateString())
            ->selectRaw('endpoint, status_code, sum(responses) as hits, sum(duration_us) as duration, min(stat_date) as first_date, max(stat_date) as last_date')
            ->groupBy('endpoint', 'status_code')->get();
        $samples = (int) $rows->sum('hits');
        $errors = $rows->where('status_code', '>=', 400)->sum('hits');

        return [
            'requests' => $counts->isEmpty() ? null : $counts->sum(),
            'average' => $counts->avg(),
            'days' => $counts->count(),
            'peakDay' => $counts->isEmpty() ? null : $counts->search($counts->max()),
            'peakCount' => $counts->max(),
            'samples' => $samples,
            'latency' => $samples ? $rows->sum('duration') / $samples / 1000 : null,
            'errorRate' => $samples ? $errors * 100 / $samples : null,
            'first' => $rows->min('first_date'),
            'last' => $rows->max('last_date'),
            'endpoints' => $rows->groupBy('endpoint')->map(fn ($group) => (int) $group->sum('hits'))->sortDesc()->all(),
            'codes' => $rows->groupBy('status_code')->map(fn ($group) => (int) $group->sum('hits'))->sortKeys()->all(),
        ];
    }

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
