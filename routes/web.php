<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\PersonController;
use App\Http\Controllers\RecurringBillController;
use App\Livewire\AuditLogs\Index as AuditLogsIndex;
use App\Livewire\Dashboard;
use App\Livewire\Permissions\Create as PermissionsCreate;
use App\Livewire\Permissions\Edit as PermissionsEdit;
use App\Livewire\Permissions\Index as PermissionsIndex;
use App\Livewire\Roles\Create as RolesCreate;
use App\Livewire\Roles\Edit as RolesEdit;
use App\Livewire\Roles\Index as RolesIndex;
use App\Livewire\Transactions\Create as TransactionsCreate;
use App\Livewire\Transactions\Edit as TransactionsEdit;
use App\Livewire\Transactions\Index as TransactionsIndex;
use App\Livewire\Users\Create as UsersCreate;
use App\Livewire\Users\Edit as UsersEdit;
use App\Livewire\Users\Index as UsersIndex;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));

Route::middleware('auth')->group(function () {
    Route::get('dashboard', Dashboard::class)->name('dashboard');

    Route::prefix('people')->name('people.')->controller(PersonController::class)->group(function () {
        Route::get('/', 'index')->middleware('can:view_any_people')->name('index');
        Route::post('/', 'store')->middleware('can:create_people')->name('store');
        Route::put('{person}', 'update')->middleware('can:update_people')->name('update');
        Route::delete('{person}', 'destroy')->middleware('can:delete_people')->name('destroy');
    });

    Route::prefix('accounts')->name('accounts.')->controller(AccountController::class)->group(function () {
        Route::get('/', 'index')->middleware('can:view_any_accounts')->name('index');
        Route::post('/', 'store')->middleware('can:create_accounts')->name('store');
        Route::put('{account}', 'update')->middleware('can:update_accounts')->name('update');
        Route::delete('{account}', 'destroy')->middleware('can:delete_accounts')->name('destroy');
    });

    Route::prefix('categories')->name('categories.')->controller(CategoryController::class)->group(function () {
        Route::get('/', 'index')->middleware('can:view_any_categories')->name('index');
        Route::post('/', 'store')->middleware('can:create_categories')->name('store');
        Route::put('{category}', 'update')->middleware('can:update_categories')->name('update');
        Route::delete('{category}', 'destroy')->middleware('can:delete_categories')->name('destroy');
    });

    Route::prefix('recurring-bills')->name('recurring-bills.')->controller(RecurringBillController::class)->group(function () {
        Route::get('/', 'index')->middleware('can:view_any_recurring_bills')->name('index');
        Route::post('/', 'store')->middleware('can:create_recurring_bills')->name('store');
        Route::put('{recurringBill}', 'update')->middleware('can:update_recurring_bills')->name('update');
        Route::delete('{recurringBill}', 'destroy')->middleware('can:delete_recurring_bills')->name('destroy');
        // "Lançar este mês" cria um lançamento: exige a permissão de lançamentos.
        Route::post('{recurringBill}/launch', 'launch')->middleware('can:create_transactions')->name('launch');
    });

    Route::prefix('transactions')->name('transactions.')->group(function () {
        Route::get('/', TransactionsIndex::class)->middleware('can:view_any_transactions')->name('index');
        Route::get('create', TransactionsCreate::class)->middleware('can:create_transactions')->name('create');
        Route::get('{transaction}/edit', TransactionsEdit::class)->middleware('can:update_transactions')->name('edit');
    });

    Route::prefix('users')->name('users.')->group(function () {
        Route::get('/', UsersIndex::class)->middleware('can:view_any_users')->name('index');
        Route::get('create', UsersCreate::class)->middleware('can:create_users')->name('create');
        Route::get('{user}/edit', UsersEdit::class)->middleware('can:update_users')->name('edit');
    });

    Route::prefix('roles')->name('roles.')->group(function () {
        Route::get('/', RolesIndex::class)->middleware('can:view_any_roles')->name('index');
        Route::get('create', RolesCreate::class)->middleware('can:create_roles')->name('create');
        Route::get('{role}/edit', RolesEdit::class)->middleware('can:update_roles')->name('edit');
    });

    Route::prefix('permissions')->name('permissions.')->group(function () {
        Route::get('/', PermissionsIndex::class)->middleware('can:view_any_permissions')->name('index');
        Route::get('create', PermissionsCreate::class)->middleware('can:create_permissions')->name('create');
        Route::get('{permission}/edit', PermissionsEdit::class)->middleware('can:update_permissions')->name('edit');
    });

    Route::get('audit-logs', AuditLogsIndex::class)->middleware('can:view_any_audit_logs')->name('audit-logs.index');
});
