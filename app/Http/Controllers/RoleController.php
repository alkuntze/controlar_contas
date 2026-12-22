<?php

namespace App\Http\Controllers;

use App\Http\Requests\RoleRequest;
use App\Support\Audit;
use App\Support\Paginacao;
use App\Support\Permissoes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function index(Request $request): Response
    {
        $filtros = [
            'busca' => trim((string) $request->query('busca', '')),
            'direcao' => $request->query('direcao') === 'desc' ? 'desc' : 'asc',
        ];

        $papeis = Role::query()
            ->with('permissions:id,name')
            ->withCount('users')
            ->when($filtros['busca'] !== '', fn ($q) => $q->where('name', 'like', '%'.$filtros['busca'].'%'))
            ->orderBy('name', $filtros['direcao'])
            ->orderBy('id')
            ->paginate(Paginacao::porPagina($request))
            ->onEachSide(1)
            ->withQueryString()
            ->through(fn (Role $papel) => [
                'id' => $papel->id,
                'name' => $papel->name,
                'permissions' => $papel->permissions->pluck('name')->values(),
                'users_count' => $papel->users_count,
            ]);

        return Inertia::render('roles/index', [
            'papeis' => $papeis,
            'filtros' => $filtros,
            'grupos' => Permissoes::agrupar(Permission::orderBy('name')->pluck('name')),
        ]);
    }

    public function store(RoleRequest $request): RedirectResponse
    {
        $permissoes = $request->validated('permissions', []);

        $role = Role::create(['name' => $request->validated('name')]);
        $role->syncPermissions($permissoes);

        Audit::created($role, 'Papel "'.$role->name.'" criado com permissões: '.implode(', ', $permissoes ?: ['—']));

        return back()->with('sucesso', 'Papel criado com sucesso.');
    }

    public function update(RoleRequest $request, Role $role): RedirectResponse
    {
        $original = $role->getOriginal();
        $antes = $role->permissions->pluck('name')->sort()->values()->all();
        $depois = collect($request->validated('permissions', []))->sort()->values()->all();

        $role->update(['name' => $request->validated('name')]);
        $role->syncPermissions($depois);

        Audit::updated($role, $original);

        if ($antes !== $depois) {
            Audit::event(
                'permissions_changed',
                'Permissões do papel "'.$role->name.'" alteradas: ['.implode(', ', $antes ?: ['—']).'] → ['.implode(', ', $depois ?: ['—']).']',
                $role,
            );
        }

        return back()->with('sucesso', 'Papel atualizado com sucesso.');
    }

    public function destroy(Role $role): RedirectResponse
    {
        Audit::deleted($role, 'Papel "'.$role->name.'" excluído.');

        $role->delete();

        return back()->with('sucesso', 'Papel excluído com sucesso.');
    }
}
