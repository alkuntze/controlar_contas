<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Tela Permissões no SPA (Inertia): listagem com busca e criar/editar/excluir em modal.
 */
class PermissionsTest extends TestCase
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

    public function test_listing_shows_the_portuguese_meaning_and_role_count(): void
    {
        Permission::findOrCreate('custom_permission');

        $this->actingAs($this->admin)->get(route('permissions.index', ['busca' => 'create_acc']))
            ->assertInertia(fn (Assert $page) => $page
                ->component('permissions/index')
                ->count('permissoes.data', 1)
                ->where('permissoes.data.0.name', 'create_accounts')
                ->where('permissoes.data.0.rotulo', 'Contas · Criar')
                ->where('permissoes.data.0.roles_count', 2));

        $this->actingAs($this->admin)->get(route('permissions.index', ['busca' => 'custom']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('permissoes.data.0.name', 'custom_permission')
                ->where('permissoes.data.0.rotulo', null)
                ->where('permissoes.data.0.roles_count', 0));

        $this->actingAs($this->admin)->get(route('permissions.index', ['direcao' => 'desc']))
            ->assertInertia(fn (Assert $page) => $page->where('permissoes.data.0.name', 'view_users'));
    }

    public function test_create_update_and_delete_are_audited(): void
    {
        $this->actingAs($this->admin)
            ->post(route('permissions.store'), ['name' => 'export_reports'])
            ->assertSessionHas('sucesso', 'Permissão criada com sucesso.');
        $permission = Permission::findByName('export_reports');

        $this->actingAs($this->admin)
            ->put(route('permissions.update', $permission), ['name' => 'export_pdf'])
            ->assertSessionHas('sucesso', 'Permissão atualizada com sucesso.');
        $this->assertSame('export_pdf', $permission->fresh()->name);

        $this->actingAs($this->admin)
            ->delete(route('permissions.destroy', $permission))
            ->assertSessionHas('sucesso', 'Permissão excluída com sucesso.');
        $this->assertModelMissing($permission);

        $this->assertDatabaseHas('audit_logs', ['event' => 'created', 'description' => 'Permissão "export_reports" criada.']);
        $this->assertDatabaseHas('audit_logs', ['event' => 'updated', 'auditable_id' => $permission->id]);
        $this->assertDatabaseHas('audit_logs', ['event' => 'deleted', 'description' => 'Permissão "export_pdf" excluída.']);
    }

    public function test_name_must_be_unique(): void
    {
        $this->actingAs($this->admin)
            ->post(route('permissions.store'), ['name' => 'create_accounts'])
            ->assertSessionHasErrors(['name']);
    }

    public function test_user_without_permission_is_forbidden(): void
    {
        $usuario = User::factory()->create();
        $usuario->assignRole('Usuário');
        $permission = Permission::findByName('create_accounts');

        $this->actingAs($usuario)->get(route('permissions.index'))->assertForbidden();
        $this->actingAs($usuario)->post(route('permissions.store'), [])->assertForbidden();
        $this->actingAs($usuario)->put(route('permissions.update', $permission), [])->assertForbidden();
        $this->actingAs($usuario)->delete(route('permissions.destroy', $permission))->assertForbidden();
    }
}
