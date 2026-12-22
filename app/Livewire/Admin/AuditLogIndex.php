<?php

namespace App\Livewire\Admin;

use App\Concerns\Livewire\Admin\WithDirectoryFilters;
use App\Models\AuditLog;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

class AuditLogIndex extends Component
{
    use WithDirectoryFilters;

    private const FILTERS = ['search', 'action', 'entity', 'from', 'to'];

    #[Url(except: '')]
    public string $action = '';

    #[Url(except: '')]
    public string $entity = '';

    #[Url(except: '')]
    public string $from = '';

    #[Url(except: '')]
    public string $to = '';

    private function boundary(string $date): ?Carbon
    {
        return validator(['date' => $date], ['date' => 'required|date_format:Y-m-d'])->passes()
            ? Carbon::parse($date, 'Asia/Kuala_Lumpur') : null;
    }

    public function render(): View
    {
        $search = trim($this->search);
        $from = $this->boundary($this->from);
        $to = $this->boundary($this->to)?->addDay();

        return view('livewire.admin.audit-log-index', [
            'auditLogs' => AuditLog::query()->with('actor')
                ->when($search !== '', fn ($query) => $query->whereHas('actor', fn ($actor) => $actor->whereLike('name', "%{$search}%")))
                ->when($this->action, fn ($query) => $query->where('action', $this->action))
                ->when($this->entity, fn ($query) => $query->where('entity_type', $this->entity))
                ->when($from, fn ($query) => $query->where('created_at', '>=', $from->utc()))
                ->when($to, fn ($query) => $query->where('created_at', '<', $to->utc()))
                ->latest()->latest('id')->paginate(20),
            'actions' => AuditLog::distinct()->orderBy('action')->pluck('action'),
            'entities' => AuditLog::distinct()->orderBy('entity_type')->pluck('entity_type'),
        ]);
    }
}
