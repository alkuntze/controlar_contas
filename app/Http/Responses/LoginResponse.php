<?php

namespace App\Http\Responses;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Contracts\RegisterResponse as RegisterResponseContract;
use Laravel\Fortify\Fortify;
use Symfony\Component\HttpFoundation\Response;

/**
 * Depois do login/cadastro, vai para a página pedida (ou o Painel).
 *
 * TRANSIÇÃO (branch feat/spa-react): enquanto o Painel e as outras telas forem Livewire,
 * o login feito pelo SPA precisa de uma visita completa (Inertia::location), porque o Inertia
 * não sabe exibir uma página que não é dele. Quando o Painel for migrado, voltar ao redirect comum.
 */
class LoginResponse implements LoginResponseContract, RegisterResponseContract
{
    /**
     * @param  Request  $request
     */
    public function toResponse($request): Response
    {
        $destino = redirect()->intended(Fortify::redirects('login'))->getTargetUrl();

        return $request->header('X-Inertia')
            ? Inertia::location($destino)
            : redirect()->to($destino);
    }
}
