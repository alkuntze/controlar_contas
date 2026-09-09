<?php

namespace App\Livewire\Permissions;

use App\Support\Audit;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Spatie\Permission\Models\Permission;

#[Layout('components.layouts.app', ['breadcrumbs' => [['label' => 'Permissões', 'url' => '/permissions'], ['label' => 'Editar']]])]
class Edit extends Component
{
    public Permission $permission;

    public string $name = '';

    public bool $modal = false;

    public function mount(Permission $permission, bool $modal = false): void
    {
        $this->authorize('update_permissions');

        $this->permission = $permission;
        $this->name = $permission->name;
        $this->modal = $modal;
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

        $original = $this->permission->getOriginal();

        $this->permission->update(['name' => $this->name]);

        Audit::updated($this->permission, $original);

        if ($this->modal) {
            $this->dispatch('toast', message: 'Permissão atualizada com sucesso.', icon: 'success');
            $this->dispatch('close-permissions-modal');

            return;
        }

        session()->flash('message', 'Permissão atualizada com sucesso.');

        $this->redirect(route('permissions.index'), navigate: false);
    }

    public function render()
    {
        return view('livewire.permissions.edit');
    }
}
