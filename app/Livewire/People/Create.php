<?php

namespace App\Livewire\People;

use App\Models\Person;
use App\Support\Audit;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app', ['breadcrumbs' => [['label' => 'Pessoas', 'url' => '/people'], ['label' => 'Nova pessoa']]])]
class Create extends Component
{
    public string $name = '';

    public bool $active = true;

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

        session()->flash('message', 'Pessoa criada com sucesso.');

        $this->redirect(route('people.index'), navigate: false);
    }

    public function render()
    {
        return view('livewire.people.create');
    }
}
