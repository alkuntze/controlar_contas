<?php

namespace App\Livewire\People;

use App\Models\Person;
use App\Support\Audit;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app', ['breadcrumbs' => [['label' => 'Pessoas', 'url' => '/people'], ['label' => 'Editar']]])]
class Edit extends Component
{
    public Person $person;

    public string $name = '';

    public bool $active = true;

    /**
     * Quando true, o componente foi aberto dentro do modal da listagem (não
     * como página cheia): ao salvar/cancelar, avisa o pai em vez de navegar.
     */
    public bool $modal = false;

    public function mount(Person $person, bool $modal = false): void
    {
        $this->authorize('update_people');

        $this->person = $person;
        $this->name = $person->name;
        $this->active = $person->active;
        $this->modal = $modal;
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

        $original = $this->person->getOriginal();

        $this->person->update([
            'name' => $this->name,
            'active' => $this->active,
        ]);

        Audit::updated($this->person, $original);

        if ($this->modal) {
            $this->dispatch('toast', message: 'Pessoa atualizada com sucesso.', icon: 'success');
            $this->dispatch('close-people-modal');

            return;
        }

        session()->flash('message', 'Pessoa atualizada com sucesso.');

        $this->redirect(route('people.index'), navigate: false);
    }

    public function render()
    {
        return view('livewire.people.edit');
    }
}
