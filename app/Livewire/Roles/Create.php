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
    public string $name = '';

    public array $selectedPermissions = [];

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
