<?php

namespace App\Livewire\Categories;

use App\Models\Category;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
class Index extends Component
{
    use WithPagination;

    public function delete(Category $category): void
    {
        $this->authorize('delete_categories');

        $category->delete();

        session()->flash('message', 'Categoria excluída com sucesso.');
    }

    public function render()
    {
        return view('livewire.categories.index', [
            'categories' => Category::with('parent')->orderBy('name')->paginate(15),
        ]);
    }
}
