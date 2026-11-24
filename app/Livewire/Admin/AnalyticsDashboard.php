<?php

namespace App\Livewire\Admin;

use App\Services\Analytics\AnalyticsDashboardMetrics;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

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

    public function render(AnalyticsDashboardMetrics $metrics): View
    {
        [$startDate, $endDate] = $this->selectedPeriod();
        $granularity = match (true) {
            $startDate === null, $startDate->diffInDays($endDate) > 730 => 'year',
            $this->timeframe === 'year', $startDate->diffInDays($endDate) > 45 => 'month',
            default => 'day',
        };

        return view('livewire.admin.analytics-dashboard', $metrics->snapshot($startDate, $endDate, $granularity))
            ->layout('layouts.app');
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
