<?php

namespace App\Livewire\People;

use App\Models\Person;
use App\Support\Audit;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app', ['breadcrumbs' => [['label' => 'Pessoas', 'url' => '/people'], ['label' => 'Nova pessoa']]])]
class Create extends Component
{
    /**
     * Quando true, o componente foi aberto dentro do modal da listagem (não
     * como página cheia): ao salvar/cancelar, avisa o pai em vez de navegar.
     */
    public bool $modal = false;

    public string $name = '';

    public bool $active = true;

    public function mount(bool $modal = false): void
    {
        $this->modal = $modal;
        $this->authorize('create_people');
    }

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'active' => ['boolean'],
        ];
    }

    public function save(): void
    {
        $this->validate();

        $person = Person::create([
            'name' => $this->name,
            'active' => $this->active,
        ]);

        Audit::created($person);

        if ($this->modal) {
            $this->dispatch('toast', message: 'Pessoa criada com sucesso.', icon: 'success');
            $this->dispatch('close-people-modal');

            return;
        }

        session()->flash('message', 'Pessoa criada com sucesso.');

        $this->redirect(route('people.index'), navigate: false);
    }

    public function render()
    {
        return view('livewire.people.create');
    }
}
