<?php

use App\Livewire\Accounts\Create as AccountsCreate;
use App\Livewire\Accounts\Edit as AccountsEdit;
use App\Livewire\Accounts\Index as AccountsIndex;
use App\Livewire\AuditLogs\Index as AuditLogsIndex;
use App\Livewire\Categories\Create as CategoriesCreate;
use App\Livewire\Categories\Edit as CategoriesEdit;
use App\Livewire\Categories\Index as CategoriesIndex;
use App\Livewire\Dashboard;
use App\Livewire\People\Create as PeopleCreate;
use App\Livewire\People\Edit as PeopleEdit;
use App\Livewire\People\Index as PeopleIndex;
use App\Livewire\Permissions\Create as PermissionsCreate;
use App\Livewire\Permissions\Edit as PermissionsEdit;
use App\Livewire\Permissions\Index as PermissionsIndex;
use App\Livewire\RecurringBills\Create as RecurringBillsCreate;
use App\Livewire\RecurringBills\Edit as RecurringBillsEdit;
use App\Livewire\RecurringBills\Index as RecurringBillsIndex;
use App\Livewire\Reports\IncomeExpense as ReportsIncomeExpense;
use App\Livewire\Reports\Index as ReportsIndex;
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

    Route::prefix('people')->name('people.')->group(function () {
        Route::get('/', PeopleIndex::class)->middleware('can:view_any_people')->name('index');
        Route::get('create', PeopleCreate::class)->middleware('can:create_people')->name('create');
        Route::get('{person}/edit', PeopleEdit::class)->middleware('can:update_people')->name('edit');
    });

    Route::prefix('accounts')->name('accounts.')->group(function () {
        Route::get('/', AccountsIndex::class)->middleware('can:view_any_accounts')->name('index');
        Route::get('create', AccountsCreate::class)->middleware('can:create_accounts')->name('create');
        Route::get('{account}/edit', AccountsEdit::class)->middleware('can:update_accounts')->name('edit');
    });

    Route::prefix('categories')->name('categories.')->group(function () {
        Route::get('/', CategoriesIndex::class)->middleware('can:view_any_categories')->name('index');
        Route::get('create', CategoriesCreate::class)->middleware('can:create_categories')->name('create');
        Route::get('{category}/edit', CategoriesEdit::class)->middleware('can:update_categories')->name('edit');
    });

    Route::prefix('recurring-bills')->name('recurring-bills.')->group(function () {
        Route::get('/', RecurringBillsIndex::class)->middleware('can:view_any_recurring_bills')->name('index');
        Route::get('create', RecurringBillsCreate::class)->middleware('can:create_recurring_bills')->name('create');
        Route::get('{recurringBill}/edit', RecurringBillsEdit::class)->middleware('can:update_recurring_bills')->name('edit');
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

    Route::prefix('reports')->name('reports.')->middleware('can:view_any_reports')->group(function () {
        Route::get('/', ReportsIndex::class)->name('index');
        Route::get('entradas-saidas', ReportsIncomeExpense::class)->name('income-expense');
    });

    Route::get('audit-logs', AuditLogsIndex::class)->middleware('can:view_any_audit_logs')->name('audit-logs.index');
});
