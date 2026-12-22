<?php

namespace App\Http\Controllers;

use App\Http\Requests\CategoryRequest;
use App\Models\Category;
use App\Support\Audit;
use App\Support\Paginacao;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    /** Colunas que a listagem deixa ordenar. */
    private const ORDENAVEIS = ['name', 'active'];

    public function index(Request $request): Response
    {
        $filtros = [
            'busca' => trim((string) $request->query('busca', '')),
            'pai' => ctype_digit((string) $request->query('pai')) ? (string) $request->query('pai') : '',
            'ativo' => in_array($request->query('ativo'), ['1', '0'], true) ? $request->query('ativo') : '',
            'ordem' => in_array($request->query('ordem'), self::ORDENAVEIS, true) ? $request->query('ordem') : 'name',
            'direcao' => $request->query('direcao') === 'desc' ? 'desc' : 'asc',
        ];

        $categorias = Category::query()
            ->with('parent:id,name')
            ->when($filtros['busca'] !== '', fn ($q) => $q->where('name', 'like', '%'.$filtros['busca'].'%'))
            ->when($filtros['pai'] !== '', fn ($q) => $q->where('parent_id', (int) $filtros['pai']))
            ->when($filtros['ativo'] !== '', fn ($q) => $q->where('active', $filtros['ativo'] === '1'))
            ->orderBy($filtros['ordem'], $filtros['direcao'])
            ->orderBy('id')
            ->paginate(Paginacao::porPagina($request))
            ->onEachSide(1)
            ->withQueryString()
            ->through(fn (Category $categoria) => [
                ...$categoria->only(['id', 'name', 'parent_id', 'active']),
                'parent_name' => $categoria->parent?->name,
            ]);

        return Inertia::render('categories/index', [
            'categorias' => $categorias,
            'filtros' => $filtros,
            'opcoesPai' => Category::orderBy('name')->get(['id', 'name'])
                ->map(fn (Category $c) => ['value' => $c->id, 'label' => $c->name]),
        ]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $category = Category::create($request->validated());

        Audit::created($category);

        return back()->with('sucesso', 'Categoria criada com sucesso.');
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $original = $category->getOriginal();

        $category->update($request->validated());

        Audit::updated($category, $original);

        return back()->with('sucesso', 'Categoria atualizada com sucesso.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        Audit::deleted($category);

        $category->delete();

        return back()->with('sucesso', 'Categoria excluída com sucesso.');
    }
}
