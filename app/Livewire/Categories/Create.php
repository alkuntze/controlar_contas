<?php

namespace App\Livewire\Categories;

use App\Models\Category;
use App\Support\Audit;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app', ['breadcrumbs' => [['label' => 'Categorias', 'url' => '/categories'], ['label' => 'Nova categoria']]])]
class Create extends Component
{
    public bool $modal = false;

    public string $name = '';

    public ?int $parent_id = null;

    public bool $active = true;

    public function mount(bool $modal = false): void
    {
        $this->modal = $modal;
        $this->authorize('create_categories');
    }

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'parent_id' => ['nullable', 'exists:categories,id'],
            'active' => ['boolean'],
        ];
    }

    public function save(): void
    {
        $this->validate();

        $category = Category::create([
            'name' => $this->name,
            'parent_id' => $this->parent_id,
            'active' => $this->active,
        ]);

        Audit::created($category);

        if ($this->modal) {
            $this->dispatch('toast', message: 'Categoria criada com sucesso.', icon: 'success');
            $this->dispatch('close-categories-modal');

            return;
        }

        session()->flash('message', 'Categoria criada com sucesso.');

        $this->redirect(route('categories.index'), navigate: false);
    }

    public function render()
    {
        return view('livewire.categories.create', [
            'parentOptions' => Category::orderBy('name')->get(),
        ]);
    }
}
