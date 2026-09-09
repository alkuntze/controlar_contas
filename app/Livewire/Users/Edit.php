<?php

namespace App\Livewire\Users;

use App\Models\Person;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Spatie\Permission\Models\Role;

#[Layout('components.layouts.app', ['breadcrumbs' => [['label' => 'Usuários', 'url' => '/users'], ['label' => 'Editar']]])]
class Edit extends Component
{
    public User $user;

    public string $name = '';

    public string $email = '';

    public string $password = '';

    public ?int $person_id = null;

    public array $selectedRoles = [];

    public bool $modal = false;

    public function mount(User $user, bool $modal = false): void
    {
        $this->authorize('update_users');

        $this->user = $user;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->person_id = $user->person_id;
        $this->selectedRoles = $user->roles->pluck('name')->all();
        $this->modal = $modal;
    }

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email:rfc,filter', 'max:255', Rule::unique('users', 'email')->ignore($this->user->id)],
            'password' => ['nullable', 'string', 'min:8'],
            'person_id' => ['nullable', 'exists:people,id'],
            'selectedRoles' => ['array'],
            'selectedRoles.*' => ['exists:roles,name'],
        ];
    }

    public function save(): void
    {
        $this->validate();

        $original = $this->user->getOriginal();
        $originalRoles = $this->user->roles->pluck('name')->all();

        $this->user->update([
            ...array_filter([
                'name' => $this->name,
                'email' => $this->email,
                'password' => $this->password ? Hash::make($this->password) : null,
            ]),
            'person_id' => $this->person_id,
        ]);

        $this->user->syncRoles($this->selectedRoles);

        Audit::updated($this->user, $original);

        if ($originalRoles !== $this->selectedRoles) {
            Audit::event(
                'roles_changed',
                'Papéis do usuário "'.$this->user->name.'" alterados: ['.implode(', ', $originalRoles ?: ['—']).'] → ['.implode(', ', $this->selectedRoles ?: ['—']).']',
                $this->user,
            );
        }

        if ($this->modal) {
            $this->dispatch('toast', message: 'Usuário atualizado com sucesso.', icon: 'success');
            $this->dispatch('close-users-modal');

            return;
        }

        session()->flash('message', 'Usuário atualizado com sucesso.');

        $this->redirect(route('users.index'), navigate: false);
    }

    public function render()
    {
        return view('livewire.users.edit', [
            'allRoles' => Role::orderBy('name')->pluck('name'),
            'people' => Person::orderBy('name')->get(),
        ]);
    }
}
