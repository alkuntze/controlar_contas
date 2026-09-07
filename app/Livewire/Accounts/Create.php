<?php

namespace App\Livewire\Accounts;

use App\Models\Account;
use App\Support\Audit;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app', ['breadcrumbs' => [['label' => 'Contas', 'url' => '/accounts'], ['label' => 'Nova conta']]])]
class Create extends Component
{
    public string $name = '';

    public string $type = 'checking';

    public string $institution = '';

    public bool $active = true;

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(array_keys(Account::TYPES))],
            'institution' => ['nullable', 'string', 'max:255'],
            'active' => ['boolean'],
        ];
    }

    public function save(): void
    {
        $this->validate();

        $account = Account::create([
            'name' => $this->name,
            'type' => $this->type,
            'institution' => $this->institution ?: null,
            'active' => $this->active,
        ]);

        Audit::created($account);

        session()->flash('message', 'Conta criada com sucesso.');

        $this->redirect(route('accounts.index'), navigate: false);
    }

    public function render()
    {
        return view('livewire.accounts.create', [
            'types' => Account::TYPES,
        ]);
    }
}
