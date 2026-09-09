<?php

namespace App\Livewire\Accounts;

use App\Models\Account;
use App\Support\Audit;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app', ['breadcrumbs' => [['label' => 'Contas']]])]
class Index extends Component
{
    use WithPagination;

    private const SORTABLE_COLUMNS = ['name', 'type', 'institution', 'active'];

    public string $sortBy = 'name';

    public string $sortDirection = 'asc';

    public string $search = '';

    public string $filterType = '';

    public string $filterActive = '';

    public bool $showCreateModal = false;

    public ?int $editingAccountId = null;

    public function openCreate(): void
    {
        $this->authorize('create_accounts');

        $this->showCreateModal = true;
    }

    public function openEdit(Account $account): void
    {
        $this->authorize('update_accounts');

        $this->editingAccountId = $account->id;
    }

    #[On('close-accounts-modal')]
    public function closeModal(): void
    {
        $this->reset(['showCreateModal', 'editingAccountId']);
    }

    public function updated(string $property): void
    {
        if ($property === 'search' || str_starts_with($property, 'filter')) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'filterType', 'filterActive']);
        $this->resetPage();
    }

    public function sort(string $column): void
    {
        if (! in_array($column, self::SORTABLE_COLUMNS, true)) {
            return;
        }

        if ($this->sortBy === $column) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortBy = $column;
            $this->sortDirection = 'asc';
        }

        $this->resetPage();
    }

    public function delete(Account $account): void
    {
        $this->authorize('delete_accounts');

        Audit::deleted($account);

        $account->delete();

        $this->dispatch('toast', message: 'Conta excluída com sucesso.', icon: 'success');
    }

    public function render()
    {
        $query = Account::query();

        if ($this->search !== '') {
            $query->where(fn ($q) => $q->where('name', 'like', '%'.$this->search.'%')
                ->orWhere('institution', 'like', '%'.$this->search.'%'));
        }

        if ($this->filterType !== '') {
            $query->where('type', $this->filterType);
        }

        if ($this->filterActive !== '') {
            $query->where('active', $this->filterActive === '1');
        }

        $query->orderBy($this->sortBy, $this->sortDirection);

        return view('livewire.accounts.index', [
            'accounts' => $query->paginate(15),
            'types' => Account::TYPES,
            'editingAccount' => $this->editingAccountId ? Account::find($this->editingAccountId) : null,
        ]);
    }
}
