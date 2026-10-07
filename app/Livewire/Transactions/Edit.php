<?php

namespace App\Livewire\Transactions;

use App\Models\Account;
use App\Models\Category;
use App\Models\Person;
use App\Models\Transaction;
use App\Support\Audit;
use App\Support\Money;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app', ['breadcrumbs' => [['label' => 'Lançamentos', 'url' => '/transactions'], ['label' => 'Editar']]])]
class Edit extends Component
{
    public Transaction $transaction;

    public string $type = 'expense';

    public ?int $person_id = null;

    public ?int $account_id = null;

    public ?int $destination_account_id = null;

    public ?int $category_id = null;

    public string $description = '';

    public string $competency_date = '';

    public ?string $due_date = null;

    public ?string $paid_at = null;

    public ?int $installment_number = null;

    public ?int $installment_total = null;

    public string $amount = '';

    public ?string $notes = null;

    public bool $modal = false;

    public function mount(Transaction $transaction, bool $modal = false): void
    {
        $this->authorize('update_transactions');

        if ($transaction->paid_at && ! auth()->user()->hasRole('Administrador')) {
            abort(403, 'Lançamentos pagos só podem ser editados por um Administrador.');
        }

        $this->transaction = $transaction;
        $this->modal = $modal;
        $this->type = $transaction->type;
        $this->person_id = $transaction->person_id;
        $this->account_id = $transaction->account_id;
        $this->destination_account_id = $transaction->destination_account_id;
        $this->category_id = $transaction->category_id;
        $this->description = $transaction->description;
        $this->competency_date = optional($transaction->competency_date)->format('Y-m-d');
        $this->due_date = optional($transaction->due_date)->format('Y-m-d');
        $this->paid_at = optional($transaction->paid_at)->format('Y-m-d');
        $this->installment_number = $transaction->installment_number;
        $this->installment_total = $transaction->installment_total;
        $this->amount = Money::format($transaction->amount);
        $this->notes = $transaction->notes;
    }

    protected function rules(): array
    {
        return [
            'type' => ['required', Rule::in(['income', 'expense', 'transfer'])],
            'person_id' => ['nullable', 'exists:people,id'],
            'account_id' => ['required', 'exists:accounts,id'],
            'destination_account_id' => [
                Rule::requiredIf(fn () => $this->type === 'transfer'),
                'nullable',
                'exists:accounts,id',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($this->type === 'transfer' && $value && $this->account_id && (int) $value === (int) $this->account_id) {
                        $fail('A conta de destino deve ser diferente da conta de origem.');
                    }
                },
            ],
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

        $original = $this->transaction->getOriginal();

        $this->transaction->update([
            ...$this->only([
                'type', 'person_id', 'account_id', 'category_id', 'description',
                'competency_date', 'due_date', 'paid_at',
                'installment_number', 'installment_total', 'notes',
            ]),
            'amount' => Money::parse($this->amount),
            ...($this->type === 'transfer' ? [
                'destination_account_id' => $this->destination_account_id,
                'category_id' => null,
                'person_id' => null,
                'due_date' => null,
                'paid_at' => $this->competency_date,
            ] : ['destination_account_id' => null]),
        ]);

        Audit::updated($this->transaction, $original);

        if ($this->modal) {
            $this->dispatch('toast', message: 'Lançamento atualizado com sucesso.', icon: 'success');
            $this->dispatch('close-transactions-modal');

            return;
        }

        session()->flash('message', 'Lançamento atualizado com sucesso.');

        $this->redirect(route('transactions.index'), navigate: false);
    }

    public function render()
    {
        return view('livewire.transactions.edit', [
            'people' => Person::orderBy('name')->get(),
            'accounts' => Account::orderBy('name')->get(),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }
}
