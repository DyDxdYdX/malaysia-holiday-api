<?php

namespace App\Concerns\Livewire\Admin;

use Livewire\Attributes\Url;
use Livewire\WithPagination;

trait WithDirectoryFilters
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    public function bootWithDirectoryFilters(): void
    {
        abort_unless(auth()->user()?->role === 'admin', 403);
    }

    public function updated(string $property): void
    {
        if (! str_starts_with($property, 'paginators.')) {
            $this->resetPage();
        }
    }

    public function hasFilters(): bool
    {
        return collect(self::FILTERS)->contains(fn (string $field) => $this->{$field} !== '');
    }

    public function clearFilters(): void
    {
        $this->reset(self::FILTERS);
        $this->resetPage();
    }

    private function filterYear(): ?int
    {
        return filter_var($this->year, FILTER_VALIDATE_INT, ['options' => ['min_range' => 2000, 'max_range' => 2100]]) ?: null;
    }
}
