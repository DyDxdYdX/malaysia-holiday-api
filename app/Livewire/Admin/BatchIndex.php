<?php

namespace App\Livewire\Admin;

use App\Concerns\Livewire\Admin\WithDirectoryFilters;
use App\Models\HolidayImportBatch;
use Illuminate\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

class BatchIndex extends Component
{
    use WithDirectoryFilters;

    private const FILTERS = ['search', 'year', 'method', 'status'];

    #[Url(except: '')]
    public string $year = '';

    #[Url(except: '')]
    public string $method = '';

    #[Url(except: '')]
    public string $status = '';

    public function render(): View
    {
        $search = trim($this->search);

        return view('livewire.admin.batch-index', [
            'batches' => HolidayImportBatch::query()->with(['source', 'importer'])
                ->when($search !== '', function ($query) use ($search) {
                    $query->where(function ($query) use ($search) {
                        $query->whereHas('source', fn ($source) => $source->whereLike('source_name', "%{$search}%"));
                        if (ctype_digit(ltrim($search, '#'))) {
                            $query->orWhere('id', (int) ltrim($search, '#'));
                        }
                    });
                })
                ->when($this->filterYear(), fn ($query, $year) => $query->where('year', $year))
                ->when($this->method, fn ($query) => $query->where('import_method', $this->method))
                ->when($this->status, fn ($query) => $query->where('status', $this->status))
                ->latest()->latest('id')->paginate(20),
        ]);
    }
}
