<?php

namespace App\Livewire\Transactions;

use App\Models\Account;
use App\Models\Category;
use App\Models\Person;
use App\Models\RecurringBill;
use App\Models\TitheSetting;
use App\Models\Transaction;
use App\Support\Audit;
use App\Support\Money;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app', ['breadcrumbs' => [['label' => 'Lançamentos', 'url' => '/transactions'], ['label' => 'Novo lançamento']]])]
class Create extends Component
{
    public bool $modal = false;

    public string $type = 'expense';

    public ?int $person_id = null;

    public ?int $account_id = null;

    public ?int $destination_account_id = null;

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

    public bool $wantsTithe = false;

    public bool $wantsOffering = false;

    public string $offeringMode = 'percent';

    public string $offeringPercent = '';

    public string $offeringValue = '';

    public function mount(bool $modal = false, ?int $recurringBillId = null): void
    {
        $this->authorize('create_transactions');

        $this->modal = $modal;
        $this->competency_date = now()->startOfMonth()->format('Y-m-d');

        $recurringBillId ??= request()->integer('recurring_bill_id') ?: null;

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

    public function updatedType(string $value): void
    {
        if ($value !== 'income') {
            $this->reset(['wantsTithe', 'wantsOffering', 'offeringMode', 'offeringPercent', 'offeringValue']);
        }
    }

    /**
     * Valida o valor fixo da oferta assim que ele muda (não só ao salvar), para
     * avisar imediatamente se ultrapassar o valor da entrada.
     */
    public function updatedOfferingValue(): void
    {
        $this->validateOnly('offeringValue');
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
            'offeringMode' => [Rule::requiredIf(fn () => $this->type === 'income' && $this->wantsOffering), Rule::in(['percent', 'value'])],
            'offeringPercent' => ['nullable', 'numeric', 'min:0.01', 'max:100'],
            'offeringValue' => [
                Rule::requiredIf(fn () => $this->type === 'income' && $this->wantsOffering && $this->offeringMode === 'value'),
                'nullable',
                'regex:/^\d{1,3}(\.\d{3})*,\d{2}$/',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($this->offeringMode === 'value' && $value && (Money::parse($value) ?? 0) > $this->entryAmount()) {
                        $fail('O valor da oferta não pode ser maior que o valor da entrada.');
                    }
                },
            ],
        ];
    }

    private function titheSettingFor(): ?TitheSetting
    {
        $query = TitheSetting::query()->where('active', true)->orderByDesc('effective_from');

        if ($this->person_id) {
            $setting = (clone $query)->where('person_id', $this->person_id)->first();

            if ($setting) {
                return $setting;
            }
        }

        return $query->whereNull('person_id')->first();
    }

    public function effectiveTithePercent(): float
    {
        return (float) ($this->titheSettingFor()?->tithe_percent ?? 10);
    }

    public function effectiveOfferingPercent(): float
    {
        return (float) ($this->titheSettingFor()?->offering_percent ?? 2);
    }

    private function entryAmount(): float
    {
        return (float) (Money::parse($this->amount) ?? 0);
    }

    public function titheAmount(): float
    {
        return round($this->entryAmount() * $this->effectiveTithePercent() / 100, 2);
    }

    public function offeringAmount(): float
    {
        if ($this->offeringMode === 'value') {
            return (float) (Money::parse($this->offeringValue) ?? 0);
        }

        $percent = is_numeric($this->offeringPercent) ? (float) $this->offeringPercent : $this->effectiveOfferingPercent();

        return round($this->entryAmount() * $percent / 100, 2);
    }

    private function titheOrOfferingCategoryId(string $name): ?int
    {
        return Category::where('name', $name)->value('id');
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

        $transaction = Transaction::create([
            ...$this->only([
                'type', 'person_id', 'account_id', 'category_id', 'recurring_bill_id', 'description',
                'competency_date', 'due_date', 'paid_at',
                'installment_number', 'installment_total', 'notes',
            ]),
            'amount' => Money::parse($this->amount),
            // Movimentação entre contas não tem categoria/pessoa/vencimento e é
            // considerada concluída no ato: paid_at = a própria competência.
            ...($this->type === 'transfer' ? [
                'destination_account_id' => $this->destination_account_id,
                'category_id' => null,
                'person_id' => null,
                'due_date' => null,
                'paid_at' => $this->competency_date,
            ] : []),
        ]);

        Audit::created($transaction);

        if ($this->type === 'income') {
            $shared = $this->only(['person_id', 'account_id', 'competency_date', 'due_date', 'paid_at']);

            if ($this->wantsTithe && $this->titheAmount() > 0) {
                $tithe = Transaction::create([
                    ...$shared,
                    'type' => 'expense',
                    'category_id' => $this->titheOrOfferingCategoryId('Dízimo'),
                    'description' => 'Dízimo referente a '.$this->description,
                    'amount' => $this->titheAmount(),
                ]);

                Audit::created($tithe, 'Dízimo gerado automaticamente a partir do lançamento "'.$this->description.'".');
            }

            if ($this->wantsOffering && $this->offeringAmount() > 0) {
                $offering = Transaction::create([
                    ...$shared,
                    'type' => 'expense',
                    'category_id' => $this->titheOrOfferingCategoryId('Oferta'),
                    'description' => 'Oferta referente a '.$this->description,
                    'amount' => $this->offeringAmount(),
                ]);

                Audit::created($offering, 'Oferta gerada automaticamente a partir do lançamento "'.$this->description.'".');
            }
        }

        if ($this->modal) {
            $this->dispatch('toast', message: 'Lançamento criado com sucesso.', icon: 'success');
            $this->dispatch('close-transactions-modal');

            return;
        }

        session()->flash('message', 'Lançamento criado com sucesso.');

        $this->redirect(route('transactions.index'), navigate: false);
    }

    public function render()
    {
        return view('livewire.transactions.create', [
            'people' => Person::orderBy('name')->get(),
            'accounts' => Account::orderBy('name')->get(),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }
}
