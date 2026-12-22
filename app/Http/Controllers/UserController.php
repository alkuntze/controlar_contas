<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserRequest;
use App\Models\Person;
use App\Models\User;
use App\Support\Audit;
use App\Support\Paginacao;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    /** Colunas que a listagem deixa ordenar. */
    private const ORDENAVEIS = ['name', 'email'];

    public function index(Request $request): Response
    {
        $papeis = Role::orderBy('name')->pluck('name');

        $filtros = [
            'busca' => trim((string) $request->query('busca', '')),
            'papel' => $papeis->contains($request->query('papel')) ? (string) $request->query('papel') : '',
            'ordem' => in_array($request->query('ordem'), self::ORDENAVEIS, true) ? $request->query('ordem') : 'name',
            'direcao' => $request->query('direcao') === 'desc' ? 'desc' : 'asc',
        ];

        $usuarios = User::query()
            ->with(['roles:id,name', 'person:id,name'])
            ->when($filtros['busca'] !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', '%'.$filtros['busca'].'%')
                ->orWhere('email', 'like', '%'.$filtros['busca'].'%')))
            ->when($filtros['papel'] !== '', fn ($q) => $q->whereHas('roles', fn ($q) => $q->where('name', $filtros['papel'])))
            ->orderBy($filtros['ordem'], $filtros['direcao'])
            ->orderBy('id')
            ->paginate(Paginacao::porPagina($request))
            ->onEachSide(1)
            ->withQueryString()
            ->through(fn (User $usuario) => [
                'id' => $usuario->id,
                'name' => $usuario->name,
                'email' => $usuario->email,
                'person_id' => $usuario->person_id,
                'person_name' => $usuario->person?->name,
                'roles' => $usuario->roles->pluck('name')->sort()->values(),
                'eu' => $usuario->is($request->user()),
            ]);

        return Inertia::render('users/index', [
            'usuarios' => $usuarios,
            'filtros' => $filtros,
            'papeis' => $papeis,
            'pessoas' => Person::orderBy('name')->get(['id', 'name'])
                ->map(fn (Person $p) => ['value' => $p->id, 'label' => $p->name]),
        ]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $papeis = $request->validated('roles', []);

        $user = User::create([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'password' => Hash::make($request->validated('password')),
            'person_id' => $request->validated('person_id'),
        ]);

        $user->syncRoles($papeis);

        Audit::created($user, 'Usuário "'.$user->name.'" criado com papéis: '.implode(', ', $papeis ?: ['—']));

        return back()->with('sucesso', 'Usuário criado com sucesso.');
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $original = $user->getOriginal();
        $papeisAntes = $user->roles->pluck('name')->sort()->values()->all();
        $papeis = collect($request->validated('roles', []))->sort()->values()->all();

        $user->update([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'person_id' => $request->validated('person_id'),
            ...($request->filled('password') ? ['password' => Hash::make($request->validated('password'))] : []),
        ]);

        $user->syncRoles($papeis);

        Audit::updated($user, $original);

        if ($papeisAntes !== $papeis) {
            Audit::event(
                'roles_changed',
                'Papéis do usuário "'.$user->name.'" alterados: ['.implode(', ', $papeisAntes ?: ['—']).'] → ['.implode(', ', $papeis ?: ['—']).']',
                $user,
            );
        }

        return back()->with('sucesso', 'Usuário atualizado com sucesso.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('erro', 'Você não pode excluir o próprio usuário.');
        }

        Audit::deleted($user, 'Usuário "'.$user->name.'" excluído.');

        $user->delete();

        return back()->with('sucesso', 'Usuário excluído com sucesso.');
    }
}
