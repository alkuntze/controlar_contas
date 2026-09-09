<?php

namespace App\Livewire\Categories;

use App\Models\Category;
use App\Support\Audit;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app', ['breadcrumbs' => [['label' => 'Categorias']]])]
class Index extends Component
{
    use WithPagination;

    private const SORTABLE_COLUMNS = ['name', 'type', 'active'];

    public string $sortBy = 'name';

    public string $sortDirection = 'asc';

    public string $search = '';

    public string $filterType = '';

    public ?int $filterParent = null;

    public string $filterActive = '';

    public bool $showCreateModal = false;

    public ?int $editingCategoryId = null;

    public function openCreate(): void
    {
        $this->authorize('create_categories');

        $this->showCreateModal = true;
    }

    public function openEdit(Category $category): void
    {
        $this->authorize('update_categories');

        $this->editingCategoryId = $category->id;
    }

    #[On('close-categories-modal')]
    public function closeModal(): void
    {
        $this->reset(['showCreateModal', 'editingCategoryId']);
    }

    public function updated(string $property): void
    {
        if ($property === 'search' || str_starts_with($property, 'filter')) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'filterType', 'filterParent', 'filterActive']);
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

    public function delete(Category $category): void
    {
        $this->authorize('delete_categories');

        Audit::deleted($category);

        $category->delete();

        $this->dispatch('toast', message: 'Categoria excluída com sucesso.', icon: 'success');
    }

    public function render()
    {
        $query = Category::query()->with('parent');

        if ($this->search !== '') {
            $query->where('name', 'like', '%'.$this->search.'%');
        }

        if ($this->filterType !== '') {
            $query->where('type', $this->filterType);
        }

        if ($this->filterParent) {
            $query->where('parent_id', $this->filterParent);
        }

        if ($this->filterActive !== '') {
            $query->where('active', $this->filterActive === '1');
        }

        $query->orderBy($this->sortBy, $this->sortDirection);

        return view('livewire.categories.index', [
            'categories' => $query->paginate(15),
            'parentOptions' => Category::orderBy('name')->get(),
            'editingCategory' => $this->editingCategoryId ? Category::find($this->editingCategoryId) : null,
        ]);
    }
}
