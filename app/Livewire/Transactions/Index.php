<?php

namespace App\Livewire\Transactions;

use App\Models\Transaction;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
class Index extends Component
{
    use WithPagination;

    public function delete(Transaction $transaction): void
    {
        $this->authorize('delete_transactions');

        $transaction->delete();

        session()->flash('message', 'Lançamento excluído com sucesso.');
    }

    public function render()
    {
        return view('livewire.transactions.index', [
            'transactions' => Transaction::with(['person', 'account', 'category'])
                ->orderByDesc('competency_date')
                ->paginate(20),
        ]);
    }
}
