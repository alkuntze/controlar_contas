<?php

namespace App\Livewire\Reports;

use App\Exports\IncomeExpenseExport;
use App\Models\Account;
use App\Models\Category;
use App\Models\Person;
use App\Models\Transaction;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;

#[Layout('components.layouts.app', ['breadcrumbs' => [['label' => 'Relatórios', 'url' => '/reports'], ['label' => 'Entradas e Saídas']]])]
class IncomeExpense extends Component
{
    public string $filterCompetency = '';

    public string $filterType = '';

    public ?int $filterPerson = null;

    public ?int $filterAccount = null;

    public ?int $filterCategory = null;

    public function mount(): void
    {
        $this->filterCompetency = now()->format('Y-m');
    }

    public function clearFilters(): void
    {
        $this->reset(['filterType', 'filterPerson', 'filterAccount', 'filterCategory']);
        $this->filterCompetency = now()->format('Y-m');
    }

    public function exportPdf()
    {
        $transactions = $this->filteredQuery()->get();

        $pdf = Pdf::loadView('reports.income-expense-pdf', [
            'transactions' => $transactions,
            'income' => $transactions->where('type', 'income')->sum('amount'),
            'expense' => $transactions->where('type', 'expense')->sum('amount'),
            'periodLabel' => $this->periodLabel(),
        ])->setPaper('a4', 'landscape');

        return response()->streamDownload(
            fn () => print $pdf->output(),
            'entradas-e-saidas-'.$this->filterCompetency.'.pdf',
        );
    }

    public function exportExcel()
    {
        return Excel::download(
            new IncomeExpenseExport($this->filteredQuery()->get()),
            'entradas-e-saidas-'.$this->filterCompetency.'.xlsx',
        );
    }

    public function render()
    {
        $transactions = $this->filteredQuery()->get();

        return view('livewire.reports.income-expense', [
            'transactions' => $transactions,
            'income' => $transactions->where('type', 'income')->sum('amount'),
            'expense' => $transactions->where('type', 'expense')->sum('amount'),
            'people' => Person::orderBy('name')->get(),
            'accounts' => Account::orderBy('name')->get(),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    private function filteredQuery(): Builder
    {
        $query = Transaction::query()->with(['person', 'account', 'category']);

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

        return $query->orderBy('competency_date')->orderBy('due_date');
    }

    private function periodLabel(): string
    {
        if (! $this->filterCompetency) {
            return 'Todos os períodos';
        }

        return ucfirst(Carbon::createFromFormat('Y-m', $this->filterCompetency)->translatedFormat('F \d\e Y'));
    }
}
