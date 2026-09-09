<?php

namespace App\Livewire\Users;

use App\Models\Person;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Spatie\Permission\Models\Role;

#[Layout('components.layouts.app', ['breadcrumbs' => [['label' => 'Usuários', 'url' => '/users'], ['label' => 'Novo usuário']]])]
class Create extends Component
{
    public bool $modal = false;

    public string $name = '';

    public string $email = '';

    public string $password = '';

    public ?int $person_id = null;

    public array $selectedRoles = [];

    public function mount(bool $modal = false): void
    {
        $this->modal = $modal;
        $this->authorize('create_users');
    }

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email:rfc,filter', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'person_id' => ['nullable', 'exists:people,id'],
            'selectedRoles' => ['array'],
            'selectedRoles.*' => ['exists:roles,name'],
        ];
    }

    public function save(): void
    {
        $this->validate();

        $user = User::create([
            'name' => $this->name,
            'email' => $this->email,
            'password' => Hash::make($this->password),
            'person_id' => $this->person_id,
        ]);

        $user->syncRoles($this->selectedRoles);

        Audit::created($user, 'Usuário "'.$user->name.'" criado com papéis: '.implode(', ', $this->selectedRoles ?: ['—']));

        if ($this->modal) {
            $this->dispatch('toast', message: 'Usuário criado com sucesso.', icon: 'success');
            $this->dispatch('close-users-modal');

            return;
        }

        session()->flash('message', 'Usuário criado com sucesso.');

        $this->redirect(route('users.index'), navigate: false);
    }

    public function render()
    {
        return view('livewire.users.create', [
            'allRoles' => Role::orderBy('name')->pluck('name'),
            'people' => Person::orderBy('name')->get(),
        ]);
    }
}
