<?php

namespace App\Livewire\Transactions;

use App\Models\Account;
use App\Models\Category;
use App\Models\Person;
use App\Models\Transaction;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class Edit extends Component
{
    public Transaction $transaction;

    public string $type = 'expense';

    public ?int $person_id = null;

    public ?int $account_id = null;

    public ?int $category_id = null;

    public string $description = '';

    public string $competency_date = '';

    public ?string $due_date = null;

    public ?string $paid_at = null;

    public ?int $installment_number = null;

    public ?int $installment_total = null;

    public string $amount = '';

    public ?string $notes = null;

    public function mount(Transaction $transaction): void
    {
        $this->transaction = $transaction;
        $this->type = $transaction->type;
        $this->person_id = $transaction->person_id;
        $this->account_id = $transaction->account_id;
        $this->category_id = $transaction->category_id;
        $this->description = $transaction->description;
        $this->competency_date = optional($transaction->competency_date)->format('Y-m-d');
        $this->due_date = optional($transaction->due_date)->format('Y-m-d');
        $this->paid_at = optional($transaction->paid_at)->format('Y-m-d');
        $this->installment_number = $transaction->installment_number;
        $this->installment_total = $transaction->installment_total;
        $this->amount = $transaction->amount;
        $this->notes = $transaction->notes;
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
            'amount' => ['required', 'numeric', 'min:0.01'],
            'notes' => ['nullable', 'string'],
        ];
    }

    public function save(): void
    {
        $this->validate();

        $this->transaction->update($this->only([
            'type', 'person_id', 'account_id', 'category_id', 'description',
            'competency_date', 'due_date', 'paid_at',
            'installment_number', 'installment_total', 'amount', 'notes',
        ]));

        session()->flash('message', 'Lançamento atualizado com sucesso.');

        $this->redirect(route('transactions.index'), navigate: false);
    }

    public function render()
    {
        return view('livewire.transactions.edit', [
            'people' => Person::orderBy('name')->get(),
            'accounts' => Account::orderBy('name')->get(),
            'categories' => Category::where('type', $this->type)->orderBy('name')->get(),
        ]);
    }
}
