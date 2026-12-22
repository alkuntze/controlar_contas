<?php

namespace App\Http\Middleware;

use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * Root view carregada na primeira visita (resources/views/app.blade.php).
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Props compartilhadas com todas as páginas.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            // Versão do sistema (arquivo VERSION), mostrada no rodapé.
            'versao' => config('app.version'),
            'auth' => [
                'user' => fn () => $request->user()?->only(['id', 'name', 'email']),
                // Nomes das permissões (spatie/laravel-permission) para esconder menus e botões.
                // O backend sempre confere de novo (middleware can: e $this->authorize).
                'permissoes' => fn () => $this->permissoes($request->user()),
                'papeis' => fn () => $request->user()?->getRoleNames()->values()->all() ?? [],
            ],
            'flash' => [
                'sucesso' => fn () => $request->session()->get('sucesso'),
                'erro' => fn () => $request->session()->get('erro'),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }

    /** @return list<string> */
    private function permissoes(?User $user): array
    {
        return $user ? $user->getAllPermissions()->pluck('name')->values()->all() : [];
    }
}
