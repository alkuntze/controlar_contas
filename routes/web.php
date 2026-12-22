<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\PersonController;
use App\Http\Controllers\RecurringBillController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));

Route::middleware('auth')->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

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

    Route::prefix('transactions')->name('transactions.')->controller(TransactionController::class)->group(function () {
        Route::get('/', 'index')->middleware('can:view_any_transactions')->name('index');
        Route::get('export/pdf', 'exportPdf')->middleware('can:view_any_transactions')->name('export.pdf');
        Route::get('export/excel', 'exportExcel')->middleware('can:view_any_transactions')->name('export.excel');
        Route::post('/', 'store')->middleware('can:create_transactions')->name('store');
        Route::put('{transaction}', 'update')->middleware('can:update_transactions')->name('update');
        Route::delete('{transaction}', 'destroy')->middleware('can:delete_transactions')->name('destroy');
        Route::post('{transaction}/pay', 'pay')->middleware('can:update_transactions')->name('pay');
    });

    Route::prefix('users')->name('users.')->controller(UserController::class)->group(function () {
        Route::get('/', 'index')->middleware('can:view_any_users')->name('index');
        Route::post('/', 'store')->middleware('can:create_users')->name('store');
        Route::put('{user}', 'update')->middleware('can:update_users')->name('update');
        Route::delete('{user}', 'destroy')->middleware('can:delete_users')->name('destroy');
    });

    Route::prefix('roles')->name('roles.')->controller(RoleController::class)->group(function () {
        Route::get('/', 'index')->middleware('can:view_any_roles')->name('index');
        Route::post('/', 'store')->middleware('can:create_roles')->name('store');
        Route::put('{role}', 'update')->middleware('can:update_roles')->name('update');
        Route::delete('{role}', 'destroy')->middleware('can:delete_roles')->name('destroy');
    });

    Route::prefix('permissions')->name('permissions.')->controller(PermissionController::class)->group(function () {
        Route::get('/', 'index')->middleware('can:view_any_permissions')->name('index');
        Route::post('/', 'store')->middleware('can:create_permissions')->name('store');
        Route::put('{permission}', 'update')->middleware('can:update_permissions')->name('update');
        Route::delete('{permission}', 'destroy')->middleware('can:delete_permissions')->name('destroy');
    });

    Route::get('audit-logs', [AuditLogController::class, 'index'])->middleware('can:view_any_audit_logs')->name('audit-logs.index');
});
