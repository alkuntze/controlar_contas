<?php

namespace App\Livewire\AuditLogs;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app', ['breadcrumbs' => [['label' => 'Auditoria']]])]
class Index extends Component
{
    use WithPagination;

    public string $search = '';

    public string $filterEvent = '';

    public ?int $filterUser = null;

    public string $filterDate = '';

    public function updated(string $property): void
    {
        if ($property === 'search' || str_starts_with($property, 'filter')) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'filterEvent', 'filterUser', 'filterDate']);
        $this->resetPage();
    }

    public function render()
    {
        $query = AuditLog::query()->with('user')->latest('created_at');

        if ($this->search !== '') {
            $query->where('description', 'like', '%'.$this->search.'%');
        }

        if ($this->filterEvent !== '') {
            $query->where('event', $this->filterEvent);
        }

        if ($this->filterUser) {
            $query->where('user_id', $this->filterUser);
        }

        if ($this->filterDate !== '') {
            $day = Carbon::createFromFormat('Y-m-d', $this->filterDate);
            $query->whereBetween('created_at', [$day->copy()->startOfDay(), $day->copy()->endOfDay()]);
        }

        return view('livewire.audit-logs.index', [
            'logs' => $query->paginate(25),
            'events' => AuditLog::query()->distinct()->orderBy('event')->pluck('event'),
            'users' => User::orderBy('name')->get(),
        ]);
    }
}
