<?php

namespace App\Livewire\Transactions;

use App\Exports\TransactionsExport;
use App\Models\Account;
use App\Models\Category;
use App\Models\Person;
use App\Models\Transaction;
use App\Support\Audit;
use App\Support\Money;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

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

    public string $filterCompetency = '';

    public string $filterType = '';

    public string $filterStatus = '';

    public ?int $filterPerson = null;

    public ?int $filterAccount = null;

    public ?int $filterCategory = null;

    public string $filterDueFrom = '';

    public string $filterDueTo = '';

    public bool $groupByCategory = false;

    public ?int $payingId = null;

    public string $payAmount = '';

    public ?int $payAccountId = null;

    public string $payPaidAt = '';

    public bool $showCreateModal = false;

    public ?int $editingTransactionId = null;

    public function openCreate(): void
    {
        $this->authorize('create_transactions');

        $this->showCreateModal = true;
    }

    public function openEdit(Transaction $transaction): void
    {
        $this->authorize('update_transactions');

        if ($transaction->paid_at && ! auth()->user()->hasRole('Administrador')) {
            abort(403, 'Lançamentos pagos só podem ser editados por um Administrador.');
        }

        $this->editingTransactionId = $transaction->id;
    }

    #[On('close-transactions-modal')]
    public function closeModal(): void
    {
        $this->reset(['showCreateModal', 'editingTransactionId']);
    }

    public function mount(): void
    {
        $this->filterCompetency = now()->format('Y-m');
    }

    public function updated(string $property): void
    {
        if (str_starts_with($property, 'filter')) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset(['filterCompetency', 'filterType', 'filterStatus', 'filterPerson', 'filterAccount', 'filterCategory', 'filterDueFrom', 'filterDueTo']);
        $this->resetPage();
    }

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

        Audit::deleted($transaction);

        $transaction->delete();

        $this->dispatch('toast', message: 'Lançamento excluído com sucesso.', icon: 'success');
    }

    public function openPay(Transaction $transaction): void
    {
        $this->authorize('update_transactions');

        if ($transaction->type !== 'expense') {
            abort(403, 'Somente lançamentos de saída podem ser marcados como pagos.');
        }

        $this->payingId = $transaction->id;
        $this->payAmount = Money::format($transaction->amount);
        $this->payPaidAt = now()->format('Y-m-d');
        $this->payAccountId = $transaction->account_id;
    }

    public function closePay(): void
    {
        $this->reset(['payingId', 'payAmount', 'payPaidAt', 'payAccountId']);
    }

    public function confirmPay(): void
    {
        $this->authorize('update_transactions');

        $this->validate([
            'payAmount' => ['required', 'regex:/^\d{1,3}(\.\d{3})*,\d{2}$/'],
            'payPaidAt' => ['required', 'date'],
            'payAccountId' => ['required', 'exists:accounts,id'],
        ]);

        $transaction = Transaction::findOrFail($this->payingId);
        $original = $transaction->getOriginal();

        $transaction->update([
            'amount' => Money::parse($this->payAmount),
            'paid_at' => $this->payPaidAt,
            'account_id' => $this->payAccountId,
        ]);

        Audit::updated($transaction, $original, 'Pagamento registrado para "'.$transaction->description.'".');

        $this->closePay();

        $this->dispatch('toast', message: 'Pagamento registrado com sucesso.', icon: 'success');
    }

    public function render()
    {
        $query = Transaction::query()->with(['person', 'account', 'destinationAccount', 'category']);

        $this->applyFilters($query);

        $this->sortBy ? $this->applyColumnSort($query, $this->sortBy, $this->sortDirection) : $this->applyDefaultSort($query);

        $totalsQuery = Transaction::query();
        $this->applyFilters($totalsQuery);
        $income = (float) (clone $totalsQuery)->where('type', 'income')->sum('amount');
        // Saídas: só o que já foi de fato pago. O que está lançado mas ainda sem
        // pagamento entra em "Previsão de saídas", não neste total.
        $expense = (float) (clone $totalsQuery)->where('type', 'expense')->whereNotNull('paid_at')->sum('amount');
        $projectedExpense = (float) (clone $totalsQuery)->where('type', 'expense')->whereNull('paid_at')->sum('amount');

        return view('livewire.transactions.index', [
            'transactions' => $this->groupByCategory ? null : $query->paginate(20),
            'groupedTransactions' => $this->groupByCategory ? $this->groupTransactions($query) : null,
            'people' => Person::orderBy('name')->get(),
            'accounts' => Account::orderBy('name')->get(),
            'categories' => Category::orderBy('name')->get(),
            'income' => $income,
            'expense' => $expense,
            'projectedExpense' => $projectedExpense,
            'payingTransaction' => $this->payingId ? Transaction::find($this->payingId) : null,
            'editingTransaction' => $this->editingTransactionId ? Transaction::find($this->editingTransactionId) : null,
        ]);
    }

    public function exportPdf()
    {
        $transactions = $this->filteredQuery()->get();

        $pdf = Pdf::loadView('livewire.transactions.pdf', [
            'transactions' => $transactions,
            'groupedTransactions' => $this->groupByCategory ? $this->groupCollection($transactions) : null,
            'income' => $transactions->where('type', 'income')->sum('amount'),
            'expense' => $transactions->where('type', 'expense')->whereNotNull('paid_at')->sum('amount'),
            'projectedExpense' => $transactions->where('type', 'expense')->whereNull('paid_at')->sum('amount'),
            'periodLabel' => $this->periodLabel(),
        ])->setPaper('a4', 'landscape');

        return response()->streamDownload(
            fn () => print $pdf->output(),
            'lancamentos-'.($this->filterCompetency ?: 'todos').'.pdf',
        );
    }

    public function exportExcel()
    {
        $transactions = $this->filteredQuery()->get();

        return Excel::download(
            new TransactionsExport($transactions, $this->groupByCategory ? $this->groupCollection($transactions) : null),
            'lancamentos-'.($this->filterCompetency ?: 'todos').'.xlsx',
        );
    }

    private function filteredQuery(): Builder
    {
        $query = Transaction::query()->with(['person', 'account', 'destinationAccount', 'category']);

        $this->applyFilters($query);

        $this->sortBy ? $this->applyColumnSort($query, $this->sortBy, $this->sortDirection) : $this->applyDefaultSort($query);

        return $query;
    }

    private function periodLabel(): string
    {
        if (! $this->filterCompetency) {
            return 'Todos os períodos';
        }

        return ucfirst(Carbon::createFromFormat('Y-m', $this->filterCompetency)->translatedFormat('F \d\e Y'));
    }

    /**
     * Agrupamento é feito em memória (não paginado) para que cada categoria
     * apareça completa, com seu totalizador logo abaixo dos lançamentos.
     */
    private function groupTransactions(Builder $query)
    {
        return $this->groupCollection($query->get());
    }

    private function groupCollection(Collection $transactions)
    {
        return $transactions
            ->groupBy(fn (Transaction $transaction) => $transaction->category_id ?? 0)
            ->map(fn ($transactions) => [
                'category' => $transactions->first()->category,
                'transactions' => $transactions,
                'total' => $transactions->sum(fn (Transaction $t) => match ($t->type) {
                    'expense' => -$t->amount,
                    'income' => $t->amount,
                    default => 0,
                }),
            ])
            ->sortBy(fn (array $group) => $group['category']?->name ?? 'zzzzz')
            ->values();
    }

    private function applyFilters(Builder $query): void
    {
        if ($this->filterCompetency) {
            $month = Carbon::createFromFormat('Y-m', $this->filterCompetency);
            $query->whereBetween('competency_date', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()]);
        }

        if ($this->filterType) {
            $query->where('type', $this->filterType);
        }

        if ($this->filterPerson) {
            $query->where('person_id', $this->filterPerson);
        }

        if ($this->filterAccount) {
            $query->where('account_id', $this->filterAccount);
        }

        if ($this->filterCategory) {
            $query->where('category_id', $this->filterCategory);
        }

        if ($this->filterDueFrom) {
            $query->whereDate('due_date', '>=', $this->filterDueFrom);
        }

        if ($this->filterDueTo) {
            $query->whereDate('due_date', '<=', $this->filterDueTo);
        }

        match ($this->filterStatus) {
            Transaction::STATUS_PAID => $query->whereNotNull('paid_at')->where('type', 'expense'),
            Transaction::STATUS_RECEIVED => $query->whereNotNull('paid_at')->where('type', 'income'),
            Transaction::STATUS_OVERDUE => $query->whereNull('paid_at')
                ->whereNotNull('due_date')
                ->whereDate('due_date', '<', now()->toDateString()),
            Transaction::STATUS_PENDING => $query->whereNull('paid_at')
                ->where(fn (Builder $q) => $q->whereNull('due_date')->orWhereDate('due_date', '>=', now()->toDateString())),
            Transaction::STATUS_TRANSFERRED => $query->where('type', 'transfer'),
            default => null,
        };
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
