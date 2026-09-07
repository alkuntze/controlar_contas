<?php

namespace App\Livewire\Permissions;

use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Permission;

#[Layout('components.layouts.app', ['breadcrumbs' => [['label' => 'Permissões']]])]
class Index extends Component
{
    use WithPagination;

    public function delete(Permission $permission): void
    {
        $this->authorize('delete_permissions');

        $permission->delete();

        $this->dispatch('toast', message: 'Permissão excluída com sucesso.', icon: 'success');
    }

    public function render()
    {
        return view('livewire.permissions.index', [
            'permissions' => Permission::orderBy('name')->paginate(20),
        ]);
    }
}
