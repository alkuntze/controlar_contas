<?php

// GET login/register/forgot-password/reset-password e os POSTs ficam com o Fortify (telas Inertia em
// App\Providers\FortifyServiceProvider). Aqui só o logout, que registra a auditoria.

use App\Support\Audit;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->post('logout', function () {
    Audit::event('logout', 'Logout realizado.', Auth::user());

    Auth::logout();

    request()->session()->invalidate();
    request()->session()->regenerateToken();

    return redirect('/login');
})->name('logout');
