<?php

namespace App\Http\Controllers;

use App\Http\Requests\PersonRequest;
use App\Models\Person;
use App\Support\Audit;
use App\Support\Paginacao;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PersonController extends Controller
{
    /** Colunas que a listagem deixa ordenar. */
    private const ORDENAVEIS = ['name', 'active'];

    public function index(Request $request): Response
    {
        $filtros = [
            'busca' => trim((string) $request->query('busca', '')),
            'ativo' => in_array($request->query('ativo'), ['1', '0'], true) ? $request->query('ativo') : '',
            'ordem' => in_array($request->query('ordem'), self::ORDENAVEIS, true) ? $request->query('ordem') : 'name',
            'direcao' => $request->query('direcao') === 'desc' ? 'desc' : 'asc',
        ];

        $pessoas = Person::query()
            ->when($filtros['busca'] !== '', fn ($q) => $q->where('name', 'like', '%'.$filtros['busca'].'%'))
            ->when($filtros['ativo'] !== '', fn ($q) => $q->where('active', $filtros['ativo'] === '1'))
            ->orderBy($filtros['ordem'], $filtros['direcao'])
            ->orderBy('id')
            ->paginate(Paginacao::porPagina($request), ['id', 'name', 'active'])
            ->onEachSide(1)
            ->withQueryString();

        return Inertia::render('people/index', [
            'pessoas' => $pessoas,
            'filtros' => $filtros,
        ]);
    }

    public function store(PersonRequest $request): RedirectResponse
    {
        $person = Person::create($request->validated());

        Audit::created($person);

        return back()->with('sucesso', 'Pessoa criada com sucesso.');
    }

    public function update(PersonRequest $request, Person $person): RedirectResponse
    {
        $original = $person->getOriginal();

        $person->update($request->validated());

        Audit::updated($person, $original);

        return back()->with('sucesso', 'Pessoa atualizada com sucesso.');
    }

    public function destroy(Person $person): RedirectResponse
    {
        Audit::deleted($person);

        $person->delete();

        return back()->with('sucesso', 'Pessoa excluída com sucesso.');
    }
}
