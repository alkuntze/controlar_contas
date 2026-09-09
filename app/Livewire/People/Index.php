<?php

namespace App\Livewire\People;

use App\Models\Person;
use App\Support\Audit;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app', ['breadcrumbs' => [['label' => 'Pessoas']]])]
class Index extends Component
{
    use WithPagination;

    private const SORTABLE_COLUMNS = ['name', 'active'];

    public string $sortBy = 'name';

    public string $sortDirection = 'asc';

    public string $search = '';

    public string $filterActive = '';

    public bool $showCreateModal = false;

    public ?int $editingPersonId = null;

    public function openCreate(): void
    {
        $this->authorize('create_people');

        $this->showCreateModal = true;
    }

    public function openEdit(Person $person): void
    {
        $this->authorize('update_people');

        $this->editingPersonId = $person->id;
    }

    #[On('close-people-modal')]
    public function closeModal(): void
    {
        $this->reset(['showCreateModal', 'editingPersonId']);
    }

    public function updated(string $property): void
    {
        if ($property === 'search' || str_starts_with($property, 'filter')) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'filterActive']);
        $this->resetPage();
    }

    public function sort(string $column): void
    {
        if (! in_array($column, self::SORTABLE_COLUMNS, true)) {
            return;
        }

        if ($this->sortBy === $column) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortBy = $column;
            $this->sortDirection = 'asc';
        }

        $this->resetPage();
    }

    public function delete(Person $person): void
    {
        $this->authorize('delete_people');

        Audit::deleted($person);

        $person->delete();

        $this->dispatch('toast', message: 'Pessoa excluída com sucesso.', icon: 'success');
    }

    public function render()
    {
        $query = Person::query();

        if ($this->search !== '') {
            $query->where('name', 'like', '%'.$this->search.'%');
        }

        if ($this->filterActive !== '') {
            $query->where('active', $this->filterActive === '1');
        }

        $query->orderBy($this->sortBy, $this->sortDirection);

        return view('livewire.people.index', [
            'people' => $query->paginate(15),
            'editingPerson' => $this->editingPersonId ? Person::find($this->editingPersonId) : null,
        ]);
    }
}
