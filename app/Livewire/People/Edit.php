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

    public function mount(Person $person): void
    {
        $this->person = $person;
        $this->name = $person->name;
        $this->active = $person->active;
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

        session()->flash('message', 'Pessoa atualizada com sucesso.');

        $this->redirect(route('people.index'), navigate: false);
    }

    public function render()
    {
        return view('livewire.people.edit');
    }
}
