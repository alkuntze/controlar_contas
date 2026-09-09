<?php

namespace App\Livewire\Permissions;

use App\Support\Audit;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Permission;

#[Layout('components.layouts.app', ['breadcrumbs' => [['label' => 'Permissões']]])]
class Index extends Component
{
    use WithPagination;

    private const SORTABLE_COLUMNS = ['name'];

    public string $sortBy = 'name';

    public string $sortDirection = 'asc';

    public string $search = '';

    public bool $showCreateModal = false;

    public ?int $editingPermissionId = null;

    public function openCreate(): void
    {
        $this->authorize('create_permissions');

        $this->showCreateModal = true;
    }

    public function openEdit(Permission $permission): void
    {
        $this->authorize('update_permissions');

        $this->editingPermissionId = $permission->id;
    }

    #[On('close-permissions-modal')]
    public function closeModal(): void
    {
        $this->reset(['showCreateModal', 'editingPermissionId']);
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

    public function delete(Permission $permission): void
    {
        $this->authorize('delete_permissions');

        Audit::deleted($permission, 'Permissão "'.$permission->name.'" excluída.');

        $permission->delete();

        $this->dispatch('toast', message: 'Permissão excluída com sucesso.', icon: 'success');
    }

    public function render()
    {
        $query = Permission::query();

        if ($this->search !== '') {
            $query->where('name', 'like', '%'.$this->search.'%');
        }

        $query->orderBy($this->sortBy, $this->sortDirection);

        return view('livewire.permissions.index', [
            'permissions' => $query->paginate(20),
            'editingPermission' => $this->editingPermissionId ? Permission::find($this->editingPermissionId) : null,
        ]);
    }
}
