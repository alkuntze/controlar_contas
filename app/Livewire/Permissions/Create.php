<?php

namespace App\Livewire\Permissions;

use Livewire\Attributes\Layout;
use Livewire\Component;
use Spatie\Permission\Models\Permission;

#[Layout('components.layouts.app', ['breadcrumbs' => [['label' => 'Permissões', 'url' => '/permissions'], ['label' => 'Nova permissão']]])]
class Create extends Component
{
    public string $name = '';

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', 'unique:permissions,name'],
        ];
    }

    public function save(): void
    {
        $this->validate();

        Permission::create(['name' => $this->name]);

        session()->flash('message', 'Permissão criada com sucesso.');

        $this->redirect(route('permissions.index'), navigate: false);
    }

    public function render()
    {
        return view('livewire.permissions.create');
    }
}
