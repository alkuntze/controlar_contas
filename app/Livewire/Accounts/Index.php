<?php

namespace App\Livewire\Accounts;

use App\Models\Account;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
class Index extends Component
{
    use WithPagination;

    public function delete(Account $account): void
    {
        $this->authorize('delete_accounts');

        $account->delete();

        session()->flash('message', 'Conta excluída com sucesso.');
    }

    public function render()
    {
        return view('livewire.accounts.index', [
            'accounts' => Account::orderBy('name')->paginate(15),
        ]);
    }
}
