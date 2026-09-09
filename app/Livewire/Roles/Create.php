<?php

namespace App\Livewire\Roles;

use App\Support\Audit;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

#[Layout('components.layouts.app', ['breadcrumbs' => [['label' => 'Papéis', 'url' => '/roles'], ['label' => 'Novo papel']]])]
class Create extends Component
{
    public bool $modal = false;

    public string $name = '';

    public array $selectedPermissions = [];

    public function mount(bool $modal = false): void
    {
        $this->modal = $modal;
        $this->authorize('create_roles');
    }

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', 'unique:roles,name'],
            'selectedPermissions' => ['array'],
            'selectedPermissions.*' => ['exists:permissions,name'],
        ];
    }

    public function save(): void
    {
        $this->validate();

        $role = Role::create(['name' => $this->name]);
        $role->syncPermissions($this->selectedPermissions);

        Audit::created($role, 'Papel "'.$role->name.'" criado com permissões: '.implode(', ', $this->selectedPermissions ?: ['—']));

        if ($this->modal) {
            $this->dispatch('toast', message: 'Papel criado com sucesso.', icon: 'success');
            $this->dispatch('close-roles-modal');

            return;
        }

        session()->flash('message', 'Papel criado com sucesso.');

        $this->redirect(route('roles.index'), navigate: false);
    }

    public function render()
    {
        return view('livewire.roles.create', [
            'allPermissions' => Permission::orderBy('name')->pluck('name'),
        ]);
    }
}
