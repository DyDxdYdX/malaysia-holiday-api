<?php

namespace App\Livewire\Admin;

use App\Concerns\Livewire\Admin\WithDirectoryFilters;
use App\Models\SchoolHoliday;
use App\Support\MalaysiaStates;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

class SchoolHolidayIndex extends Component
{
    use WithDirectoryFilters;

    private const FILTERS = ['search', 'year', 'stateCode', 'status', 'group'];

    #[Url(except: '')]
    public string $year = '';

    #[Url(as: 'state_code', except: '')]
    public string $stateCode = '';

    #[Url(except: '')]
    public string $status = '';

    #[Url(except: '')]
    public string $group = '';

    #[Locked]
    public ?int $editing = null;

    public function edit(int $id): void
    {
        $this->editing = $id;
        $this->modal('edit-record')->show();
    }

    public function render(): View
    {
        $search = trim($this->search);
        $year = $this->filterYear() ?? now()->year;

        return view('livewire.admin.school-holiday-index', [
            'editingRecord' => $this->editing ? SchoolHoliday::findOrFail($this->editing) : null,
            'academicYear' => $year,
            'schoolHolidays' => SchoolHoliday::where('year', $year)
                ->when($search !== '', fn ($query) => $query->whereLike('name', "%{$search}%"))
                ->when($this->stateCode, fn ($query) => $query->forState(strtoupper($this->stateCode)))
                ->when($this->status, fn ($query) => $query->where('status', $this->status))
                ->when($this->group, fn ($query) => $query->where('school_group', $this->group))
                ->orderBy('start_date')->orderBy('school_group')->orderBy('id')->paginate(50),
            'draftCount' => SchoolHoliday::where('year', $year)->where('status', 'draft')->count(),
            'stateOptions' => MalaysiaStates::options(),
            'schoolGroups' => MalaysiaStates::schoolGroups(),
        ]);
    }
}
