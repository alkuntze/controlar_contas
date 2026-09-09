<?php

namespace App\Livewire\RecurringBills;

use App\Models\Account;
use App\Models\Category;
use App\Models\Person;
use App\Models\RecurringBill;
use App\Support\Audit;
use App\Support\Money;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app', ['breadcrumbs' => [['label' => 'Contas Recorrentes', 'url' => '/recurring-bills'], ['label' => 'Editar']]])]
class Edit extends Component
{
    public RecurringBill $recurringBill;

    public string $description = '';

    public ?int $category_id = null;

    public ?int $account_id = null;

    public ?int $person_id = null;

    public ?string $default_amount = null;

    public int $due_day = 1;

    public ?int $installment_total = null;

    public ?int $installment_start = null;

    public string $start_date = '';

    public ?string $end_date = null;

    public bool $active = true;

    public bool $modal = false;

    public function mount(RecurringBill $recurringBill, bool $modal = false): void
    {
        $this->authorize('update_recurring_bills');

        $this->recurringBill = $recurringBill;
        $this->description = $recurringBill->description;
        $this->category_id = $recurringBill->category_id;
        $this->account_id = $recurringBill->account_id;
        $this->person_id = $recurringBill->person_id;
        $this->default_amount = Money::format($recurringBill->default_amount);
        $this->due_day = $recurringBill->due_day;
        $this->installment_total = $recurringBill->installment_total;
        $this->installment_start = $recurringBill->installment_start;
        $this->start_date = optional($recurringBill->start_date)->format('Y-m-d');
        $this->end_date = optional($recurringBill->end_date)->format('Y-m-d');
        $this->active = $recurringBill->active;
        $this->modal = $modal;
    }

    protected function rules(): array
    {
        return [
            'description' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'exists:categories,id'],
            'account_id' => ['nullable', 'exists:accounts,id'],
            'person_id' => ['nullable', 'exists:people,id'],
            'default_amount' => ['nullable', 'regex:/^\d{1,3}(\.\d{3})*,\d{2}$/'],
            'due_day' => ['required', 'integer', 'between:1,31'],
            'installment_total' => ['nullable', 'integer', 'min:1'],
            'installment_start' => ['nullable', 'integer', 'min:1'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'active' => ['boolean'],
        ];
    }

    public function save(): void
    {
        $this->validate();

        $original = $this->recurringBill->getOriginal();

        $this->recurringBill->update([
            ...$this->only([
                'description', 'category_id', 'account_id', 'person_id',
                'due_day', 'installment_total', 'installment_start',
                'start_date', 'end_date', 'active',
            ]),
            'default_amount' => Money::parse($this->default_amount),
        ]);

        Audit::updated($this->recurringBill, $original);

        if ($this->modal) {
            $this->dispatch('toast', message: 'Conta recorrente atualizada com sucesso.', icon: 'success');
            $this->dispatch('close-recurring-bills-modal');

            return;
        }

        session()->flash('message', 'Conta recorrente atualizada com sucesso.');

        $this->redirect(route('recurring-bills.index'), navigate: false);
    }

    public function render()
    {
        return view('livewire.recurring-bills.edit', [
            'categories' => Category::where('type', 'expense')->orderBy('name')->get(),
            'accounts' => Account::orderBy('name')->get(),
            'people' => Person::orderBy('name')->get(),
        ]);
    }
}
