<?php

namespace App\Livewire\Permissions;

use App\Support\Audit;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Spatie\Permission\Models\Permission;

#[Layout('components.layouts.app', ['breadcrumbs' => [['label' => 'Permissões', 'url' => '/permissions'], ['label' => 'Nova permissão']]])]
class Create extends Component
{
    public bool $modal = false;

    public string $name = '';

    public function mount(bool $modal = false): void
    {
        $this->modal = $modal;
        $this->authorize('create_permissions');
    }

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', 'unique:permissions,name'],
        ];
    }

    public function save(): void
    {
        $this->validate();

        $permission = Permission::create(['name' => $this->name]);

        Audit::created($permission, 'Permissão "'.$permission->name.'" criada.');

        if ($this->modal) {
            $this->dispatch('toast', message: 'Permissão criada com sucesso.', icon: 'success');
            $this->dispatch('close-permissions-modal');

            return;
        }

        session()->flash('message', 'Permissão criada com sucesso.');

        $this->redirect(route('permissions.index'), navigate: false);
    }

    public function render()
    {
        return view('livewire.permissions.create');
    }
}
