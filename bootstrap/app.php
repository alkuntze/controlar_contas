<?php

use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            Route::middleware('web')
                ->group(__DIR__.'/../routes/auth.php');
        },
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);

        // Tema (claro/escuro) e estado da sidebar são lidos pelo JS: não criptografar.
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->web(append: [
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Erros dentro da SPA: em vez da página HTML do Laravel (que recarregaria tudo), uma página Inertia.
        $exceptions->respond(function (Response $resposta, Throwable $e, Request $request) {
            $status = $resposta->getStatusCode();

            // Telas Livewire (ainda não migradas) seguem com o tratamento do próprio Livewire.
            if ($request->is('livewire/*') || $request->expectsJson()) {
                return $resposta;
            }

            // Sessão expirada (token CSRF vencido): volta com aviso, sem o confirm() nativo.
            if ($status === 419) {
                return $request->user()
                    ? back()->with('erro', 'A página ficou aberta por muito tempo. Tente de novo.')
                    : redirect()->route('login')->with('erro', 'Sua sessão expirou. Entre de novo.');
            }

            // Em desenvolvimento, o 500 continua mostrando o erro detalhado.
            $mostrar = [403, 404, 503, ...(app()->hasDebugModeEnabled() ? [] : [500])];

            if (in_array($status, $mostrar, true)) {
                return Inertia::render('erro', ['status' => $status])
                    ->toResponse($request)
                    ->setStatusCode($status);
            }

            return $resposta;
        });
    })->create();
