<?php

namespace App\Livewire\Accounts;

use App\Models\Account;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class Create extends Component
{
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

        Account::create([
            'name' => $this->name,
            'type' => $this->type,
            'institution' => $this->institution ?: null,
            'active' => $this->active,
        ]);

        session()->flash('message', 'Conta criada com sucesso.');

        $this->redirect(route('accounts.index'), navigate: false);
    }

    public function render()
    {
        return view('livewire.accounts.create');
    }
}
