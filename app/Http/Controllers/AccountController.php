<?php

namespace App\Http\Controllers;

use App\Http\Requests\AccountRequest;
use App\Models\Account;
use App\Support\Audit;
use App\Support\Paginacao;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AccountController extends Controller
{
    /** Colunas que a listagem deixa ordenar. */
    private const ORDENAVEIS = ['name', 'type', 'institution', 'active'];

    public function index(Request $request): Response
    {
        $filtros = [
            'busca' => trim((string) $request->query('busca', '')),
            'tipo' => array_key_exists((string) $request->query('tipo'), Account::TYPES) ? (string) $request->query('tipo') : '',
            'ativo' => in_array($request->query('ativo'), ['1', '0'], true) ? $request->query('ativo') : '',
            'ordem' => in_array($request->query('ordem'), self::ORDENAVEIS, true) ? $request->query('ordem') : 'name',
            'direcao' => $request->query('direcao') === 'desc' ? 'desc' : 'asc',
        ];

        $contas = Account::query()
            ->when($filtros['busca'] !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', '%'.$filtros['busca'].'%')
                ->orWhere('institution', 'like', '%'.$filtros['busca'].'%')))
            ->when($filtros['tipo'] !== '', fn ($q) => $q->where('type', $filtros['tipo']))
            ->when($filtros['ativo'] !== '', fn ($q) => $q->where('active', $filtros['ativo'] === '1'))
            ->orderBy($filtros['ordem'], $filtros['direcao'])
            ->orderBy('id')
            ->paginate(Paginacao::porPagina($request), ['id', 'name', 'type', 'institution', 'active'])
            ->onEachSide(1)
            ->withQueryString()
            ->through(fn (Account $conta) => [
                ...$conta->only(['id', 'name', 'type', 'institution', 'active']),
                'type_label' => $conta->typeLabel(),
            ]);

        return Inertia::render('accounts/index', [
            'contas' => $contas,
            'filtros' => $filtros,
            'tipos' => collect(Account::TYPES)->map(fn ($label, $value) => compact('value', 'label'))->values(),
        ]);
    }

    public function store(AccountRequest $request): RedirectResponse
    {
        $account = Account::create($this->dados($request));

        Audit::created($account);

        return back()->with('sucesso', 'Conta criada com sucesso.');
    }

    public function update(AccountRequest $request, Account $account): RedirectResponse
    {
        $original = $account->getOriginal();

        $account->update($this->dados($request));

        Audit::updated($account, $original);

        return back()->with('sucesso', 'Conta atualizada com sucesso.');
    }

    public function destroy(Account $account): RedirectResponse
    {
        Audit::deleted($account);

        $account->delete();

        return back()->with('sucesso', 'Conta excluída com sucesso.');
    }

    /** @return array<string, mixed> */
    private function dados(AccountRequest $request): array
    {
        $dados = $request->validated();
        $dados['institution'] = ($dados['institution'] ?? '') ?: null;

        return $dados;
    }
}
