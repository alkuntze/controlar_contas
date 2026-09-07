<?php

namespace App\Livewire\People;

use App\Models\Person;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app', ['breadcrumbs' => [['label' => 'Pessoas']]])]
class Index extends Component
{
    use WithPagination;

    public function delete(Person $person): void
    {
        $this->authorize('delete_people');

        $person->delete();

        $this->dispatch('toast', message: 'Pessoa excluída com sucesso.', icon: 'success');
    }

    public function render()
    {
        return view('livewire.people.index', [
            'people' => Person::orderBy('name')->paginate(15),
        ]);
    }
}
