<?php

namespace App\Livewire\Users;

use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Role;

#[Layout('components.layouts.app', ['breadcrumbs' => [['label' => 'Usuários']]])]
class Index extends Component
{
    use WithPagination;

    private const SORTABLE_COLUMNS = ['name', 'email'];

    public string $sortBy = 'name';

    public string $sortDirection = 'asc';

    public string $search = '';

    public string $filterRole = '';

    public bool $showCreateModal = false;

    public ?int $editingUserId = null;

    public function openCreate(): void
    {
        $this->authorize('create_users');

        $this->showCreateModal = true;
    }

    public function openEdit(User $user): void
    {
        $this->authorize('update_users');

        $this->editingUserId = $user->id;
    }

    #[On('close-users-modal')]
    public function closeModal(): void
    {
        $this->reset(['showCreateModal', 'editingUserId']);
    }

    public function updated(string $property): void
    {
        if ($property === 'search' || str_starts_with($property, 'filter')) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'filterRole']);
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

    public function delete(User $user): void
    {
        $this->authorize('delete_users');

        if ($user->is(Auth::user())) {
            $this->dispatch('toast', message: 'Você não pode excluir o próprio usuário.', icon: 'warning');

            return;
        }

        Audit::deleted($user, 'Usuário "'.$user->name.'" excluído.');

        $user->delete();

        $this->dispatch('toast', message: 'Usuário excluído com sucesso.', icon: 'success');
    }

    public function render()
    {
        $query = User::query()->with('roles');

        if ($this->search !== '') {
            $query->where(fn ($q) => $q->where('name', 'like', '%'.$this->search.'%')
                ->orWhere('email', 'like', '%'.$this->search.'%'));
        }

        if ($this->filterRole !== '') {
            $query->whereHas('roles', fn ($q) => $q->where('name', $this->filterRole));
        }

        $query->orderBy($this->sortBy, $this->sortDirection);

        return view('livewire.users.index', [
            'users' => $query->paginate(15),
            'allRoles' => Role::orderBy('name')->pluck('name'),
            'editingUser' => $this->editingUserId ? User::find($this->editingUserId) : null,
        ]);
    }
}
