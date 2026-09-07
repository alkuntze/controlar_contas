<?php

namespace App\Livewire\RecurringBills;

use App\Models\RecurringBill;
use App\Models\Transaction;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app', ['breadcrumbs' => [['label' => 'Contas Recorrentes']]])]
class Index extends Component
{
    use WithPagination;

    public function delete(RecurringBill $recurringBill): void
    {
        $this->authorize('delete_recurring_bills');

        $recurringBill->delete();

        $this->dispatch('toast', message: 'Conta recorrente excluída com sucesso.', icon: 'success');
    }

    public function render()
    {
        return view('livewire.recurring-bills.index', [
            'recurringBills' => RecurringBill::with(['category', 'account', 'person'])->orderBy('description')->paginate(15),
            'launchedThisMonthIds' => Transaction::whereNotNull('recurring_bill_id')
                ->whereBetween('competency_date', [now()->startOfMonth(), now()->endOfMonth()])
                ->pluck('recurring_bill_id')
                ->all(),
        ]);
    }
}
