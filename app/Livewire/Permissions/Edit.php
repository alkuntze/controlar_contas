<?php

namespace App\Livewire\Permissions;

use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Spatie\Permission\Models\Permission;

#[Layout('components.layouts.app', ['breadcrumbs' => [['label' => 'Permissões', 'url' => '/permissions'], ['label' => 'Editar']]])]
class Edit extends Component
{
    public Permission $permission;

    public string $name = '';

    public function mount(Permission $permission): void
    {
        $this->permission = $permission;
        $this->name = $permission->name;
    }

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('permissions', 'name')->ignore($this->permission->id)],
        ];
    }

    public function save(): void
    {
        $this->validate();

        $this->permission->update(['name' => $this->name]);

        session()->flash('message', 'Permissão atualizada com sucesso.');

        $this->redirect(route('permissions.index'), navigate: false);
    }

    public function render()
    {
        return view('livewire.permissions.edit');
    }
}
