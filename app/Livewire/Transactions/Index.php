<?php

namespace App\Livewire\Transactions;

use App\Models\Transaction;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app', ['breadcrumbs' => [['label' => 'Lançamentos']]])]
class Index extends Component
{
    use WithPagination;

    /**
     * Colunas ordenáveis clicando no título e a expressão SQL usada para cada uma.
     * As que dependem de tabela relacionada usam LEFT JOIN (relações 1:1, sem risco
     * de duplicar linhas).
     */
    private const SORTABLE_COLUMNS = [
        'competency_date', 'due_date', 'paid_at', 'type', 'description',
        'person', 'account', 'category', 'amount', 'status',
    ];

    public ?string $sortBy = null;

    public string $sortDirection = 'asc';

    public function sort(string $column): void
    {
        if (! in_array($column, self::SORTABLE_COLUMNS, true)) {
            return;
        }

        if ($this->sortBy === $column) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortBy = $column;
            $this->sortDirection = 'asc';
        }

        $this->resetPage();
    }

    public function delete(Transaction $transaction): void
    {
        $this->authorize('delete_transactions');

        $transaction->delete();

        $this->dispatch('toast', message: 'Lançamento excluído com sucesso.', icon: 'success');
    }

    public function render()
    {
        $query = Transaction::query()->with(['person', 'account', 'category']);

        $this->sortBy ? $this->applyColumnSort($query, $this->sortBy, $this->sortDirection) : $this->applyDefaultSort($query);

        return view('livewire.transactions.index', [
            'transactions' => $query->paginate(20),
        ]);
    }

    /**
     * Padrão: atrasados primeiro, depois pendentes, depois pagos; dentro de
     * cada grupo, do vencimento mais antigo para o mais atual.
     */
    private function applyDefaultSort(Builder $query): void
    {
        $query->orderByRaw($this->statusPriorityExpression().' asc')
            ->orderBy('due_date', 'asc');
    }

    private function applyColumnSort(Builder $query, string $column, string $direction): void
    {
        match ($column) {
            'competency_date', 'due_date', 'paid_at', 'type', 'description', 'amount' => $query->orderBy('transactions.'.$column, $direction),
            'person' => $query->leftJoin('people', 'people.id', '=', 'transactions.person_id')
                ->orderBy('people.name', $direction)->select('transactions.*'),
            'account' => $query->leftJoin('accounts', 'accounts.id', '=', 'transactions.account_id')
                ->orderBy('accounts.name', $direction)->select('transactions.*'),
            'category' => $query->leftJoin('categories', 'categories.id', '=', 'transactions.category_id')
                ->orderBy('categories.name', $direction)->select('transactions.*'),
            'status' => $query->orderByRaw($this->statusPriorityExpression().' '.$direction),
            default => null,
        };
    }

    private function statusPriorityExpression(): string
    {
        return 'case
            when paid_at is not null then 2
            when due_date is not null and due_date < current_date then 0
            else 1
        end';
    }
}
