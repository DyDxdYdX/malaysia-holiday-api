<?php

namespace App\Livewire\Admin;

use App\Concerns\Livewire\Admin\WithDirectoryFilters;
use App\Models\HolidaySource;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

class SourceIndex extends Component
{
    use WithDirectoryFilters;

    private const FILTERS = ['search', 'year', 'type', 'status'];

    #[Url(except: '')]
    public string $year = '';

    #[Url(except: '')]
    public string $type = '';

    #[Url(except: '')]
    public string $status = '';

    #[Locked]
    public ?int $selectedId = null;

    public bool $importing = false;

    public function showSource(int $id, bool $importing = false): void
    {
        $this->selectedId = $id;
        $this->importing = $importing;
        $this->modal('source-details')->show();
    }

    public function closeSource(): void
    {
        $this->selectedId = null;
    }

    public function render(): View
    {
        $search = trim($this->search);

        return view('livewire.admin.source-index', [
            'selectedSource' => $this->selectedId ? HolidaySource::with($this->importing ? [] : ['uploader', 'importBatches' => fn ($query) => $query->latest()])->findOrFail($this->selectedId) : null,
            'sources' => HolidaySource::query()->with('uploader')->withCount('importBatches')
                ->when($search !== '', fn ($query) => $query->whereLike('source_name', "%{$search}%"))
                ->when($this->filterYear(), fn ($query, $year) => $query->where('year', $year))
                ->when($this->type, fn ($query) => $query->where('source_type', $this->type))
                ->when($this->status, fn ($query) => $query->where('status', $this->status))
                ->latest()->latest('id')->paginate(20),
        ]);
    }
}
