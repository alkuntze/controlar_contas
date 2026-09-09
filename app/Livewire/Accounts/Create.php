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
    public bool $modal = false;

    public string $name = '';

    public string $type = 'checking';

    public string $institution = '';

    public bool $active = true;

    public function mount(bool $modal = false): void
    {
        $this->modal = $modal;
        $this->authorize('create_accounts');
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

        $account = Account::create([
            'name' => $this->name,
            'type' => $this->type,
            'institution' => $this->institution ?: null,
            'active' => $this->active,
        ]);

        Audit::created($account);

        if ($this->modal) {
            $this->dispatch('toast', message: 'Conta criada com sucesso.', icon: 'success');
            $this->dispatch('close-accounts-modal');

            return;
        }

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
