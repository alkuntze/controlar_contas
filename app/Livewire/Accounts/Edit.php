<?php

namespace App\Livewire\Accounts;

use App\Models\Account;
use App\Support\Audit;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app', ['breadcrumbs' => [['label' => 'Contas', 'url' => '/accounts'], ['label' => 'Editar']]])]
class Edit extends Component
{
    public Account $account;

    public string $name = '';

    public string $type = 'checking';

    public string $institution = '';

    public bool $active = true;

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
            'type' => ['required', Rule::in(array_keys(Account::TYPES))],
            'institution' => ['nullable', 'string', 'max:255'],
            'active' => ['boolean'],
        ];
    }

    public function save(): void
    {
        $this->validate();

        $original = $this->account->getOriginal();

        $this->account->update([
            'name' => $this->name,
            'type' => $this->type,
            'institution' => $this->institution ?: null,
            'active' => $this->active,
        ]);

        Audit::updated($this->account, $original);

        session()->flash('message', 'Conta atualizada com sucesso.');

        $this->redirect(route('accounts.index'), navigate: false);
    }

    public function render()
    {
        return view('livewire.accounts.edit', [
            'types' => Account::TYPES,
        ]);
    }
}
