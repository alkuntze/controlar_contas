<?php

namespace App\Livewire\Transactions;

use App\Models\Account;
use App\Models\Category;
use App\Models\Person;
use App\Models\RecurringBill;
use App\Models\Transaction;
use App\Support\Money;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app', ['breadcrumbs' => [['label' => 'Lançamentos', 'url' => '/transactions'], ['label' => 'Novo lançamento']]])]
class Create extends Component
{
    public string $type = 'expense';

    public ?int $person_id = null;

    public ?int $account_id = null;

    public ?int $category_id = null;

    public ?int $recurring_bill_id = null;

    public string $description = '';

    public string $competency_date = '';

    public ?string $due_date = null;

    public ?string $paid_at = null;

    public ?int $installment_number = null;

    public ?int $installment_total = null;

    public string $amount = '';

    public ?string $notes = null;

    public function mount(): void
    {
        $this->competency_date = now()->startOfMonth()->format('Y-m-d');

        $recurringBillId = request()->integer('recurring_bill_id');

        if (! $recurringBillId) {
            return;
        }

        $bill = RecurringBill::find($recurringBillId);

        if (! $bill) {
            return;
        }

        $this->recurring_bill_id = $bill->id;
        $this->type = 'expense';
        $this->person_id = $bill->person_id;
        $this->account_id = $bill->account_id;
        $this->category_id = $bill->category_id;
        $this->description = $bill->description;
        $this->due_date = $bill->dueDateFor(now())->format('Y-m-d');
        $this->amount = Money::format($bill->default_amount);
    }

    protected function rules(): array
    {
        return [
            'type' => ['required', Rule::in(['income', 'expense'])],
            'person_id' => ['nullable', 'exists:people,id'],
            'account_id' => ['required', 'exists:accounts,id'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'description' => ['required', 'string', 'max:255'],
            'competency_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date'],
            'paid_at' => ['nullable', 'date'],
            'installment_number' => ['nullable', 'integer', 'min:1'],
            'installment_total' => ['nullable', 'integer', 'min:1'],
            'amount' => ['required', 'regex:/^\d{1,3}(\.\d{3})*,\d{2}$/'],
            'notes' => ['nullable', 'string'],
        ];
    }

    public function save(): void
    {
        $this->validate();

        if ($this->recurring_bill_id && Transaction::where('recurring_bill_id', $this->recurring_bill_id)
            ->whereBetween('competency_date', [
                Carbon::parse($this->competency_date)->startOfMonth(),
                Carbon::parse($this->competency_date)->endOfMonth(),
            ])
            ->exists()) {
            $this->addError('competency_date', 'Esta conta recorrente já tem um lançamento neste mês.');

            return;
        }

        Transaction::create([
            ...$this->only([
                'type', 'person_id', 'account_id', 'category_id', 'recurring_bill_id', 'description',
                'competency_date', 'due_date', 'paid_at',
                'installment_number', 'installment_total', 'notes',
            ]),
            'amount' => Money::parse($this->amount),
        ]);

        session()->flash('message', 'Lançamento criado com sucesso.');

        $this->redirect(route('transactions.index'), navigate: false);
    }

    public function render()
    {
        return view('livewire.transactions.create', [
            'people' => Person::orderBy('name')->get(),
            'accounts' => Account::orderBy('name')->get(),
            'categories' => Category::where('type', $this->type)->orderBy('name')->get(),
        ]);
    }
}
