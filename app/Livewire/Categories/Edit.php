<?php

namespace App\Livewire\Categories;

use App\Models\Category;
use App\Support\Audit;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app', ['breadcrumbs' => [['label' => 'Categorias', 'url' => '/categories'], ['label' => 'Editar']]])]
class Edit extends Component
{
    public Category $category;

    public string $name = '';

    public string $type = 'expense';

    public ?int $parent_id = null;

    public bool $active = true;

    public function mount(Category $category): void
    {
        $this->category = $category;
        $this->name = $category->name;
        $this->type = $category->type;
        $this->parent_id = $category->parent_id;
        $this->active = $category->active;
    }

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(['income', 'expense'])],
            'parent_id' => ['nullable', 'exists:categories,id', Rule::notIn([$this->category->id])],
            'active' => ['boolean'],
        ];
    }

    public function save(): void
    {
        $this->validate();

        $original = $this->category->getOriginal();

        $this->category->update([
            'name' => $this->name,
            'type' => $this->type,
            'parent_id' => $this->parent_id,
            'active' => $this->active,
        ]);

        Audit::updated($this->category, $original);

        session()->flash('message', 'Categoria atualizada com sucesso.');

        $this->redirect(route('categories.index'), navigate: false);
    }

    public function render()
    {
        return view('livewire.categories.edit', [
            'parentOptions' => Category::where('id', '!=', $this->category->id)->orderBy('name')->get(),
        ]);
    }
}
