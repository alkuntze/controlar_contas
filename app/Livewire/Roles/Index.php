<?php

namespace App\Livewire\Roles;

use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Role;

#[Layout('components.layouts.app', ['breadcrumbs' => [['label' => 'Papéis']]])]
class Index extends Component
{
    use WithPagination;

    public function delete(Role $role): void
    {
        $this->authorize('delete_roles');

        $role->delete();

        $this->dispatch('toast', message: 'Papel excluído com sucesso.', icon: 'success');
    }

    public function render()
    {
        return view('livewire.roles.index', [
            'roles' => Role::with('permissions')->orderBy('name')->paginate(15),
        ]);
    }
}
