<?php

namespace App\Livewire\Admin;

use App\Services\Analytics\AnalyticsDashboardMetrics;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AnalyticsDashboard extends Component
{
    public string $timeframe = '7days';

    public bool $isCustomRangeOpen = false;

    public string $customStartDate = '';

    public string $customEndDate = '';

    #[Locked]
    public string $appliedStartDate = '';

    #[Locked]
    public string $appliedEndDate = '';

    public function mount(): void
    {
        $this->customStartDate = now()->subDays(6)->toDateString();
        $this->customEndDate = now()->toDateString();
        $this->appliedStartDate = $this->customStartDate;
        $this->appliedEndDate = $this->customEndDate;
    }

    public function openCustomRange(): void
    {
        $this->isCustomRangeOpen = true;
    }

    public function applyCustomRange(): void
    {
        $this->validate([
            'customStartDate' => ['required', 'date_format:Y-m-d', 'before_or_equal:customEndDate', 'before_or_equal:today'],
            'customEndDate' => ['required', 'date_format:Y-m-d', 'after_or_equal:customStartDate', 'before_or_equal:today'],
        ]);

        $this->appliedStartDate = $this->customStartDate;
        $this->appliedEndDate = $this->customEndDate;
        $this->timeframe = 'custom';
        $this->isCustomRangeOpen = false;
    }

    public function export(AnalyticsDashboardMetrics $metrics): StreamedResponse
    {
        abort_unless(auth()->user()?->role === 'admin', 403);
        [$start, $end] = $this->selectedPeriod();
        $stats = $metrics->performance($start, $end);
        $chart = $metrics->snapshot($start, $end, $this->granularity($start, $end))['chartData'];

        return response()->streamDownload(function () use ($stats, $chart): void {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Metric', 'Period or category', 'Value'], escape: '');
            foreach ($chart as $date => $count) {
                fputcsv($file, ['Recorded API requests', $date, $count], escape: '');
            }
            foreach (['endpoints' => 'Endpoint responses', 'codes' => 'HTTP responses'] as $key => $label) {
                foreach ($stats[$key] as $name => $count) {
                    fputcsv($file, [$label, $name, $count], escape: '');
                }
            }
            foreach (['average' => 'Requests per recorded day', 'latency' => 'Average response (ms)', 'errorRate' => 'Error rate (%)'] as $key => $label) {
                fputcsv($file, [$label, 'Selected period', $stats[$key]], escape: '');
            }
            fclose($file);
        }, 'api-analytics-'.($start?->toDateString() ?? 'all').'-'.$end->toDateString().'.csv', ['Content-Type' => 'text/csv']);
    }

    public function render(AnalyticsDashboardMetrics $metrics): View
    {
        [$startDate, $endDate] = $this->selectedPeriod();
        $previousEnd = $startDate?->copy()->subDay()->endOfDay();
        $previousStart = $previousEnd?->copy()->subDays((int) $startDate->diffInDays($endDate->copy()->startOfDay()))->startOfDay();

        return view('livewire.admin.analytics-dashboard', [
            ...$metrics->snapshot($startDate, $endDate, $this->granularity($startDate, $endDate)),
            'stats' => $metrics->performance($startDate, $endDate),
            'previous' => $previousEnd ? $metrics->performance($previousStart, $previousEnd) : null,
            'comparison' => $previousEnd ? $previousStart->format('j M Y').' – '.$previousEnd->format('j M Y') : null,
        ])->layout('layouts.app');
    }

    private function granularity(?CarbonInterface $startDate, CarbonInterface $endDate): string
    {
        return match (true) {
            $startDate === null, $startDate->diffInDays($endDate) > 730 => 'year',
            $this->timeframe === 'year', $startDate->diffInDays($endDate) > 45 => 'month',
            default => 'day',
        };

    }

    /**
     * @return array{0: CarbonInterface|null, 1: CarbonInterface}
     */
    private function selectedPeriod(): array
    {
        return match ($this->timeframe) {
            'today' => [now()->startOfDay(), now()->endOfDay()],
            '30days' => [now()->subDays(29)->startOfDay(), now()->endOfDay()],
            'month' => [now()->startOfMonth(), now()->endOfDay()],
            'year' => [now()->startOfYear(), now()->endOfDay()],
            'all' => [null, now()->endOfDay()],
            'custom' => [
                Carbon::createFromFormat('Y-m-d', $this->appliedStartDate)->startOfDay(),
                Carbon::createFromFormat('Y-m-d', $this->appliedEndDate)->endOfDay(),
            ],
            default => [now()->subDays(6)->startOfDay(), now()->endOfDay()],
        };
    }
}
