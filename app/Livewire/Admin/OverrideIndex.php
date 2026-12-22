<?php

namespace App\Livewire\Admin;

use App\Concerns\Livewire\Admin\WithDirectoryFilters;
use App\Models\AuditLog;
use App\Models\Holiday;
use App\Models\HolidayOverride;
use App\Support\MalaysiaStates;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

class OverrideIndex extends Component
{
    use WithDirectoryFilters;

    private const FILTERS = ['search', 'year', 'stateCode', 'action'];

    #[Url(except: '')]
    public string $year = '';

    #[Url(as: 'state_code', except: '')]
    public string $stateCode = '';

    #[Url(except: '')]
    public string $action = '';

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
        $record = $this->editing ? HolidayOverride::findOrFail($this->editing) : null;
        $overrides = HolidayOverride::query()->with(['holiday', 'approver'])
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query->whereLike('name', "%{$search}%")->orWhereLike('reason', "%{$search}%")))
            ->when($this->filterYear(), fn ($query, $year) => $query->where('year', $year))
            ->when($this->stateCode, fn ($query) => $query->where('state_code', strtoupper($this->stateCode)))
            ->when($this->action, fn ($query) => $query->where('action', $this->action))
            ->latest()->latest('id')->paginate(20);

        return view('livewire.admin.override-index', [
            'editingRecord' => $record,
            'holidays' => $record ? Holiday::with('states')->where('status', 'published')->orWhere('id', $record->holiday_id)
                ->orderByRaw('case when id = ? then 0 else 1 end', [$record->holiday_id])->latest('date')->limit(100)->get() : [],
            'overrides' => $overrides,
            'originals' => AuditLog::where('entity_type', 'holiday_override')->where('action', 'override_created')
                ->whereIn('entity_id', $overrides->pluck('id'))->pluck('old_values', 'entity_id'),
            'stateOptions' => MalaysiaStates::options(),
        ]);
    }
}
