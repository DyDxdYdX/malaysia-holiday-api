<?php

namespace App\Livewire\Admin;

use App\Concerns\Livewire\Admin\WithDirectoryFilters;
use App\Models\Holiday;
use App\Support\MalaysiaStates;
use Illuminate\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

class HolidayIndex extends Component
{
    use WithDirectoryFilters;

    private const FILTERS = ['search', 'year', 'stateCode', 'scope'];

    #[Url(except: '')]
    public string $year = '';

    #[Url(as: 'state_code', except: '')]
    public string $stateCode = '';

    #[Url(except: '')]
    public string $scope = '';

    public function render(): View
    {
        $search = trim($this->search);
        $year = $this->filterYear();
        $stateCode = strtoupper(trim($this->stateCode));
        $scope = trim($this->scope);

        return view('livewire.admin.holiday-index', [
            'holidays' => Holiday::query()
                ->when($search !== '', function ($query) use ($search) {
                    $query->where(function ($nested) use ($search) {
                        $nested->whereLike('name', "%{$search}%")
                            ->orWhereLike('source_note', "%{$search}%")
                            ->orWhereLike('date', "%{$search}%")
                            ->orWhereHas('states', function ($stateQuery) use ($search): void {
                                $stateQuery->whereLike('state_code', "%{$search}%");
                            });
                    });
                })
                ->when($year > 0, fn ($query) => $query->where('year', $year))
                ->when($stateCode !== '', function ($query) use ($stateCode): void {
                    $query->whereHas('states', function ($stateQuery) use ($stateCode): void {
                        $stateQuery->where('state_code', $stateCode);
                    });
                })
                ->when($scope !== '', fn ($query) => $query->where('scope', $scope))
                ->latest('date')
                ->with('states')
                ->paginate(20),
            'stateOptions' => MalaysiaStates::options(),
        ]);
    }
}
