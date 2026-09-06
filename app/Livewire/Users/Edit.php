<?php

namespace App\Livewire\Users;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Spatie\Permission\Models\Role;

#[Layout('components.layouts.app')]
class Edit extends Component
{
    public User $user;

    public string $name = '';

    public string $email = '';

    public string $password = '';

    public array $selectedRoles = [];

    public function mount(User $user): void
    {
        $this->user = $user;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->selectedRoles = $user->roles->pluck('name')->all();
    }

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->user->id)],
            'password' => ['nullable', 'string', 'min:8'],
            'selectedRoles' => ['array'],
            'selectedRoles.*' => ['exists:roles,name'],
        ];
    }

    public function save(): void
    {
        $this->validate();

        $this->user->update(array_filter([
            'name' => $this->name,
            'email' => $this->email,
            'password' => $this->password ? Hash::make($this->password) : null,
        ]));

        $this->user->syncRoles($this->selectedRoles);

        session()->flash('message', 'Usuário atualizado com sucesso.');

        $this->redirect(route('users.index'), navigate: false);
    }

    public function render()
    {
        return view('livewire.users.edit', [
            'allRoles' => Role::orderBy('name')->pluck('name'),
        ]);
    }
}
