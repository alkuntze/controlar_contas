<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Tela Papéis no SPA (Inertia): listagem com busca e criar/editar/excluir em modal,
 * com as permissões agrupadas por recurso.
 */
class RolesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('Administrador');
    }

    public function test_listing_counts_permissions_and_users_and_searches(): void
    {
        $this->actingAs($this->admin)->get(route('roles.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('roles/index')
                ->where('papeis.data.0.name', 'Administrador')
                ->where('papeis.data.0.users_count', 1)
                ->count('papeis.data.0.permissions', 45)
                ->where('papeis.data.1.name', 'Usuário')
                ->count('papeis.data.1.permissions', 25));

        $this->actingAs($this->admin)->get(route('roles.index', ['busca' => 'Usu']))
            ->assertInertia(fn (Assert $page) => $page->count('papeis.data', 1)->where('papeis.data.0.name', 'Usuário'));

        $this->actingAs($this->admin)->get(route('roles.index', ['direcao' => 'desc']))
            ->assertInertia(fn (Assert $page) => $page->where('papeis.data.0.name', 'Usuário'));
    }

    public function test_permissions_are_grouped_by_resource_with_portuguese_labels(): void
    {
        Permission::findOrCreate('export_reports');

        $this->actingAs($this->admin)->get(route('roles.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('grupos.0.recurso', 'transactions')
                ->where('grupos.0.rotulo', 'Lançamentos')
                ->where('grupos.0.permissoes', [
                    ['name' => 'view_any_transactions', 'acao' => 'Listar'],
                    ['name' => 'view_transactions', 'acao' => 'Ver'],
                    ['name' => 'create_transactions', 'acao' => 'Criar'],
                    ['name' => 'update_transactions', 'acao' => 'Editar'],
                    ['name' => 'delete_transactions', 'acao' => 'Excluir'],
                ])
                ->where('grupos.8.rotulo', 'Auditoria')
                ->where('grupos.9.rotulo', 'Outras')
                ->where('grupos.9.permissoes', [['name' => 'export_reports', 'acao' => 'export_reports']]));
    }

    public function test_creating_a_role_syncs_permissions_and_audits(): void
    {
        $this->actingAs($this->admin)->from(route('roles.index'))
            ->post(route('roles.store'), ['name' => 'Financeiro', 'permissions' => ['view_any_transactions', 'create_transactions']])
            ->assertRedirect(route('roles.index'))
            ->assertSessionHas('sucesso', 'Papel criado com sucesso.');

        $role = Role::findByName('Financeiro');
        $this->assertEqualsCanonicalizing(['view_any_transactions', 'create_transactions'], $role->permissions->pluck('name')->all());
        $this->assertDatabaseHas('audit_logs', ['event' => 'created', 'auditable_id' => $role->id]);
    }

    public function test_validation_requires_a_unique_name_and_existing_permissions(): void
    {
        $this->actingAs($this->admin)
            ->post(route('roles.store'), ['name' => 'Usuário', 'permissions' => ['nao_existe']])
            ->assertSessionHasErrors(['name', 'permissions.0']);
    }

    public function test_editing_a_role_logs_permission_changes(): void
    {
        $role = Role::create(['name' => 'Financeiro']);
        $role->syncPermissions(['view_any_transactions']);

        $this->actingAs($this->admin)
            ->put(route('roles.update', $role), ['name' => 'Financeiro', 'permissions' => ['view_any_transactions', 'create_transactions']])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('sucesso', 'Papel atualizado com sucesso.');

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'permissions_changed',
            'description' => 'Permissões do papel "Financeiro" alteradas: [view_any_transactions] → [create_transactions, view_any_transactions]',
        ]);

        // Sem permissões enviadas: o papel fica sem nenhuma.
        $this->actingAs($this->admin)->put(route('roles.update', $role), ['name' => 'Financeiro'])->assertSessionHasNoErrors();
        $this->assertCount(0, $role->fresh()->permissions);
    }

    public function test_deleting_a_role_audits(): void
    {
        $role = Role::create(['name' => 'Financeiro']);

        $this->actingAs($this->admin)->delete(route('roles.destroy', $role))
            ->assertSessionHas('sucesso', 'Papel excluído com sucesso.');

        $this->assertModelMissing($role);
        $this->assertDatabaseHas('audit_logs', ['event' => 'deleted', 'description' => 'Papel "Financeiro" excluído.']);
    }

    public function test_user_without_permission_is_forbidden(): void
    {
        $usuario = User::factory()->create();
        $usuario->assignRole('Usuário');
        $role = Role::findByName('Usuário');

        $this->actingAs($usuario)->get(route('roles.index'))->assertForbidden();
        $this->actingAs($usuario)->post(route('roles.store'), [])->assertForbidden();
        $this->actingAs($usuario)->put(route('roles.update', $role), [])->assertForbidden();
        $this->actingAs($usuario)->delete(route('roles.destroy', $role))->assertForbidden();
    }
}
