<?php

namespace App\Livewire\Categories;

use App\Models\Category;
use App\Support\Audit;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app', ['breadcrumbs' => [['label' => 'Categorias', 'url' => '/categories'], ['label' => 'Nova categoria']]])]
class Create extends Component
{
    public string $name = '';

    public string $type = 'expense';

    public ?int $parent_id = null;

    public bool $active = true;

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(['income', 'expense'])],
            'parent_id' => ['nullable', 'exists:categories,id'],
            'active' => ['boolean'],
        ];
    }

    public function save(): void
    {
        $this->validate();

        $category = Category::create([
            'name' => $this->name,
            'type' => $this->type,
            'parent_id' => $this->parent_id,
            'active' => $this->active,
        ]);

        Audit::created($category);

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
