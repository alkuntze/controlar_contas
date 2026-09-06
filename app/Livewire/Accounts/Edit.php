<?php

namespace App\Livewire\Accounts;

use App\Models\Account;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class Edit extends Component
{
    public Account $account;

    public string $name = '';

    public string $type = 'checking';

    public string $institution = '';

    public bool $active = true;

    public array $types = [
        'checking' => 'Conta corrente',
        'savings' => 'Poupança',
        'cash' => 'Dinheiro',
        'meal_voucher' => 'Vale-alimentação',
        'credit_card' => 'Cartão de crédito',
    ];

    public function mount(Account $account): void
    {
        $this->account = $account;
        $this->name = $account->name;
        $this->type = $account->type;
        $this->institution = (string) $account->institution;
        $this->active = $account->active;
    }

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(array_keys($this->types))],
            'institution' => ['nullable', 'string', 'max:255'],
            'active' => ['boolean'],
        ];
    }

    public function save(): void
    {
        $this->validate();

        $this->account->update([
            'name' => $this->name,
            'type' => $this->type,
            'institution' => $this->institution ?: null,
            'active' => $this->active,
        ]);

        session()->flash('message', 'Conta atualizada com sucesso.');

        $this->redirect(route('accounts.index'), navigate: false);
    }

    public function render()
    {
        return view('livewire.accounts.edit');
    }
}
