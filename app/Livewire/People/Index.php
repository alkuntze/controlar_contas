<?php

namespace App\Livewire\People;

use App\Models\Person;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
class Index extends Component
{
    use WithPagination;

    public function delete(Person $person): void
    {
        $this->authorize('delete_people');

        $person->delete();

        session()->flash('message', 'Pessoa excluída com sucesso.');
    }

    public function render()
    {
        return view('livewire.people.index', [
            'people' => Person::orderBy('name')->paginate(15),
        ]);
    }
}
