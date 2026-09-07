<?php

namespace App\Livewire\Users;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app', ['breadcrumbs' => [['label' => 'Usuários']]])]
class Index extends Component
{
    use WithPagination;

    public function delete(User $user): void
    {
        $this->authorize('delete_users');

        if ($user->is(Auth::user())) {
            $this->dispatch('toast', message: 'Você não pode excluir o próprio usuário.', icon: 'warning');

            return;
        }

        $user->delete();

        $this->dispatch('toast', message: 'Usuário excluído com sucesso.', icon: 'success');
    }

    public function render()
    {
        return view('livewire.users.index', [
            'users' => User::with('roles')->orderBy('name')->paginate(15),
        ]);
    }
}
