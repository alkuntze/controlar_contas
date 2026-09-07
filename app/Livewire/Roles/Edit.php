<?php

namespace App\Livewire\Roles;

use App\Support\Audit;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

#[Layout('components.layouts.app', ['breadcrumbs' => [['label' => 'Papéis', 'url' => '/roles'], ['label' => 'Editar']]])]
class Edit extends Component
{
    public Role $role;

    public string $name = '';

    public array $selectedPermissions = [];

    public function mount(Role $role): void
    {
        $this->role = $role;
        $this->name = $role->name;
        $this->selectedPermissions = $role->permissions->pluck('name')->all();
    }

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('roles', 'name')->ignore($this->role->id)],
            'selectedPermissions' => ['array'],
            'selectedPermissions.*' => ['exists:permissions,name'],
        ];
    }

    public function save(): void
    {
        $this->validate();

        $original = $this->role->getOriginal();
        $originalPermissions = $this->role->permissions->pluck('name')->all();

        $this->role->update(['name' => $this->name]);
        $this->role->syncPermissions($this->selectedPermissions);

        Audit::updated($this->role, $original);

        if ($originalPermissions !== $this->selectedPermissions) {
            Audit::event(
                'permissions_changed',
                'Permissões do papel "'.$this->role->name.'" alteradas: ['.implode(', ', $originalPermissions ?: ['—']).'] → ['.implode(', ', $this->selectedPermissions ?: ['—']).']',
                $this->role,
            );
        }

        session()->flash('message', 'Papel atualizado com sucesso.');

        $this->redirect(route('roles.index'), navigate: false);
    }

    public function render()
    {
        return view('livewire.roles.edit', [
            'allPermissions' => Permission::orderBy('name')->pluck('name'),
        ]);
    }
}
