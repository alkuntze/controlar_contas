<?php

namespace App\Livewire\Users;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
class Index extends Component
{
    use WithPagination;

    public function delete(User $user): void
    {
        $this->authorize('delete_users');

        if ($user->is(Auth::user())) {
            session()->flash('message', 'Você não pode excluir o próprio usuário.');

            return;
        }

        $user->delete();

        session()->flash('message', 'Usuário excluído com sucesso.');
    }

    public function render()
    {
        return view('livewire.users.index', [
            'users' => User::with('roles')->orderBy('name')->paginate(15),
        ]);
    }
}
