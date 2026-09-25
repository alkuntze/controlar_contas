<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Resources managed only by the Administrador role.
     */
    private const ADMIN_ONLY_RESOURCES = ['users', 'roles', 'permissions', 'audit_logs'];

    /**
     * Resources every authenticated user (Usuário) can manage.
     */
    private const FINANCIAL_RESOURCES = [
        'people',
        'accounts',
        'categories',
        'recurring_bills',
        'transactions',
        'reports',
    ];

    private const ACTIONS = ['view_any', 'view', 'create', 'update', 'delete'];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $resources = [...self::ADMIN_ONLY_RESOURCES, ...self::FINANCIAL_RESOURCES];

        foreach ($resources as $resource) {
            foreach (self::ACTIONS as $action) {
                Permission::findOrCreate("{$action}_{$resource}");
            }
        }

        $administrador = Role::findOrCreate('Administrador');
        $administrador->syncPermissions(Permission::all());

        $financialPermissions = Permission::query()
            ->where(function ($query) {
                foreach (self::FINANCIAL_RESOURCES as $resource) {
                    $query->orWhere('name', 'like', "%_{$resource}");
                }
            })
            ->get();

        $usuario = Role::findOrCreate('Usuário');
        $usuario->syncPermissions($financialPermissions);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
