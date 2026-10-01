<?php

namespace App\Livewire\RecurringBills;

use App\Models\Account;
use App\Models\Category;
use App\Models\Person;
use App\Models\RecurringBill;
use App\Models\Transaction;
use App\Support\Audit;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app', ['breadcrumbs' => [['label' => 'Contas Recorrentes']]])]
class Index extends Component
{
    use WithPagination;

    private const SORTABLE_COLUMNS = ['description', 'due_day', 'default_amount', 'active'];

    public string $sortBy = 'description';

    public string $sortDirection = 'asc';

    public string $search = '';

    public ?int $filterCategory = null;

    public ?int $filterAccount = null;

    public ?int $filterPerson = null;

    public string $filterActive = '';

    public bool $groupByCategory = false;

    public bool $showCreateModal = false;

    public ?int $editingRecurringBillId = null;

    public ?int $launchingRecurringBillId = null;

    public function openCreate(): void
    {
        $this->authorize('create_recurring_bills');

        $this->showCreateModal = true;
    }

    public function openEdit(RecurringBill $recurringBill): void
    {
        $this->authorize('update_recurring_bills');

        $this->editingRecurringBillId = $recurringBill->id;
    }

    public function openLaunch(RecurringBill $recurringBill): void
    {
        $this->authorize('create_transactions');

        $this->launchingRecurringBillId = $recurringBill->id;
    }

    #[On('close-recurring-bills-modal')]
    public function closeModal(): void
    {
        $this->reset(['showCreateModal', 'editingRecurringBillId']);
    }

    #[On('close-transactions-modal')]
    public function closeLaunchModal(): void
    {
        $this->reset(['launchingRecurringBillId']);
    }

    public function updated(string $property): void
    {
        if ($property === 'search' || str_starts_with($property, 'filter')) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'filterCategory', 'filterAccount', 'filterPerson', 'filterActive']);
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

    public function delete(RecurringBill $recurringBill): void
    {
        $this->authorize('delete_recurring_bills');

        Audit::deleted($recurringBill);

        $recurringBill->delete();

        $this->dispatch('toast', message: 'Conta recorrente excluída com sucesso.', icon: 'success');
    }

    public function render()
    {
        $query = RecurringBill::query()->with(['category', 'account', 'person']);

        if ($this->search !== '') {
            $query->where('description', 'like', '%'.$this->search.'%');
        }

        if ($this->filterCategory) {
            $query->where('category_id', $this->filterCategory);
        }

        if ($this->filterAccount) {
            $query->where('account_id', $this->filterAccount);
        }

        if ($this->filterPerson) {
            $query->where('person_id', $this->filterPerson);
        }

        if ($this->filterActive !== '') {
            $query->where('active', $this->filterActive === '1');
        }

        $query->orderBy($this->sortBy, $this->sortDirection);

        return view('livewire.recurring-bills.index', [
            'recurringBills' => $this->groupByCategory ? null : $query->paginate(15),
            'groupedRecurringBills' => $this->groupByCategory ? $this->groupRecurringBills($query) : null,
            'categories' => Category::orderBy('name')->get(),
            'accounts' => Account::orderBy('name')->get(),
            'people' => Person::orderBy('name')->get(),
            'launchedThisMonthIds' => Transaction::whereNotNull('recurring_bill_id')
                ->whereBetween('competency_date', [now()->startOfMonth(), now()->endOfMonth()])
                ->pluck('recurring_bill_id')
                ->all(),
            'editingRecurringBill' => $this->editingRecurringBillId ? RecurringBill::find($this->editingRecurringBillId) : null,
            'launchingRecurringBill' => $this->launchingRecurringBillId ? RecurringBill::find($this->launchingRecurringBillId) : null,
        ]);
    }

    /**
     * Agrupamento é feito em memória (não paginado) para que cada categoria
     * apareça completa, com seu totalizador logo abaixo das contas recorrentes.
     */
    private function groupRecurringBills(Builder $query)
    {
        return $query->get()
            ->groupBy(fn (RecurringBill $bill) => $bill->category_id ?? 0)
            ->map(fn ($bills) => [
                'category' => $bills->first()->category,
                'bills' => $bills,
                'total' => (float) $bills->sum('default_amount'),
            ])
            ->sortBy(fn (array $group) => $group['category']?->name ?? 'zzzzz')
            ->values();
    }
}
