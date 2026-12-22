<?php

namespace App\Http\Controllers;

use App\Http\Requests\PermissionRequest;
use App\Support\Audit;
use App\Support\Paginacao;
use App\Support\Permissoes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Permission;

class PermissionController extends Controller
{
    public function index(Request $request): Response
    {
        $filtros = [
            'busca' => trim((string) $request->query('busca', '')),
            'direcao' => $request->query('direcao') === 'desc' ? 'desc' : 'asc',
        ];

        $permissoes = Permission::query()
            ->withCount('roles')
            ->when($filtros['busca'] !== '', fn ($q) => $q->where('name', 'like', '%'.$filtros['busca'].'%'))
            ->orderBy('name', $filtros['direcao'])
            ->orderBy('id')
            ->paginate(Paginacao::porPagina($request))
            ->onEachSide(1)
            ->withQueryString()
            ->through(fn (Permission $permissao) => [
                'id' => $permissao->id,
                'name' => $permissao->name,
                'rotulo' => Permissoes::rotulo($permissao->name),
                'roles_count' => $permissao->roles_count,
            ]);

        return Inertia::render('permissions/index', [
            'permissoes' => $permissoes,
            'filtros' => $filtros,
        ]);
    }

    public function store(PermissionRequest $request): RedirectResponse
    {
        $permission = Permission::create(['name' => $request->validated('name')]);

        Audit::created($permission, 'Permissão "'.$permission->name.'" criada.');

        return back()->with('sucesso', 'Permissão criada com sucesso.');
    }

    public function update(PermissionRequest $request, Permission $permission): RedirectResponse
    {
        $original = $permission->getOriginal();

        $permission->update(['name' => $request->validated('name')]);

        Audit::updated($permission, $original);

        return back()->with('sucesso', 'Permissão atualizada com sucesso.');
    }

    public function destroy(Permission $permission): RedirectResponse
    {
        Audit::deleted($permission, 'Permissão "'.$permission->name.'" excluída.');

        $permission->delete();

        return back()->with('sucesso', 'Permissão excluída com sucesso.');
    }
}
