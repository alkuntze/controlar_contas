<?php

namespace App\Livewire\Roles;

use App\Support\Audit;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Role;

#[Layout('components.layouts.app', ['breadcrumbs' => [['label' => 'Papéis']]])]
class Index extends Component
{
    use WithPagination;

    private const SORTABLE_COLUMNS = ['name'];

    public string $sortBy = 'name';

    public string $sortDirection = 'asc';

    public string $search = '';

    public bool $showCreateModal = false;

    public ?int $editingRoleId = null;

    public function openCreate(): void
    {
        $this->authorize('create_roles');

        $this->showCreateModal = true;
    }

    public function openEdit(Role $role): void
    {
        $this->authorize('update_roles');

        $this->editingRoleId = $role->id;
    }

    #[On('close-roles-modal')]
    public function closeModal(): void
    {
        $this->reset(['showCreateModal', 'editingRoleId']);
    }

    public function updated(string $property): void
    {
        if ($property === 'search') {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset(['search']);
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

    public function delete(Role $role): void
    {
        $this->authorize('delete_roles');

        Audit::deleted($role, 'Papel "'.$role->name.'" excluído.');

        $role->delete();

        $this->dispatch('toast', message: 'Papel excluído com sucesso.', icon: 'success');
    }

    public function render()
    {
        $query = Role::query()->with('permissions');

        if ($this->search !== '') {
            $query->where('name', 'like', '%'.$this->search.'%');
        }

        $query->orderBy($this->sortBy, $this->sortDirection);

        return view('livewire.roles.index', [
            'roles' => $query->paginate(15),
            'editingRole' => $this->editingRoleId ? Role::find($this->editingRoleId) : null,
        ]);
    }
}
