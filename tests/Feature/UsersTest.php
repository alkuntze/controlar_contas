<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Person;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Tela Usuários no SPA (Inertia): listagem com busca/papel/ordenação e criar/editar/excluir em modal.
 */
class UsersTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);

        $this->admin = User::factory()->create(['name' => 'Alessandro', 'email' => 'ale@example.com']);
        $this->admin->assignRole('Administrador');
    }

    /** @return list<string> */
    private function nomes(array $query = []): array
    {
        return array_column(
            $this->actingAs($this->admin)->get(route('users.index', $query))->assertOk()
                ->viewData('page')['props']['usuarios']['data'],
            'name',
        );
    }

    public function test_listing_shows_roles_person_and_marks_the_logged_user(): void
    {
        $graciela = Person::create(['name' => 'Graciela', 'active' => true]);
        $usuario = User::factory()->create(['name' => 'Graciela', 'person_id' => $graciela->id]);
        $usuario->assignRole('Usuário');

        $this->actingAs($this->admin)->get(route('users.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('users/index')
                ->where('papeis', ['Administrador', 'Usuário'])
                ->where('pessoas.0', ['value' => $graciela->id, 'label' => 'Graciela'])
                ->where('usuarios.data.0.name', 'Alessandro')
                ->where('usuarios.data.0.eu', true)
                ->where('usuarios.data.0.roles', ['Administrador'])
                ->where('usuarios.data.1.person_name', 'Graciela')
                ->where('usuarios.data.1.eu', false)
                ->missing('usuarios.data.0.password'));
    }

    public function test_listing_searches_filters_by_role_and_sorts(): void
    {
        User::factory()->create(['name' => 'Zeca', 'email' => 'aaa@example.com'])->assignRole('Usuário');

        $this->assertSame(['Alessandro', 'Zeca'], $this->nomes());
        $this->assertSame(['Zeca', 'Alessandro'], $this->nomes(['direcao' => 'desc']));
        $this->assertSame(['Zeca', 'Alessandro'], $this->nomes(['ordem' => 'email']));
        $this->assertSame(['Zeca'], $this->nomes(['papel' => 'Usuário']));
        $this->assertSame(['Alessandro'], $this->nomes(['busca' => 'ale@']));
        // Valores inválidos são ignorados.
        $this->assertSame(['Alessandro', 'Zeca'], $this->nomes(['papel' => 'Inexistente', 'ordem' => 'password']));
    }

    public function test_creating_a_user_hashes_the_password_assigns_roles_and_audits(): void
    {
        $this->actingAs($this->admin)->from(route('users.index'))
            ->post(route('users.store'), [
                'name' => 'Graciela',
                'email' => 'gra@example.com',
                'password' => 'senha-forte-123',
                'roles' => ['Usuário'],
            ])
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('sucesso', 'Usuário criado com sucesso.');

        $user = User::where('email', 'gra@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('senha-forte-123', $user->password));
        $this->assertSame(['Usuário'], $user->getRoleNames()->all());
        $this->assertDatabaseHas('audit_logs', ['event' => 'created', 'auditable_id' => $user->id, 'description' => 'Usuário "Graciela" criado com papéis: Usuário']);
    }

    public function test_creating_requires_password_and_unique_email(): void
    {
        $this->actingAs($this->admin)
            ->post(route('users.store'), ['name' => 'Outro', 'email' => 'ale@example.com', 'password' => ''])
            ->assertSessionHasErrors(['email', 'password']);

        $this->actingAs($this->admin)
            ->post(route('users.store'), ['name' => 'Outro', 'email' => 'outro@example.com', 'password' => 'curta'])
            ->assertSessionHasErrors(['password' => 'O campo senha deve ter pelo menos 8 caracteres.']);
    }

    public function test_editing_keeps_the_password_when_blank_and_logs_role_changes(): void
    {
        $user = User::factory()->create(['name' => 'Graciela', 'password' => Hash::make('senha-antiga-1')]);
        $user->assignRole('Usuário');

        $this->actingAs($this->admin)
            ->put(route('users.update', $user), [
                'name' => 'Graciela K.',
                'email' => $user->email,
                'password' => '',
                'roles' => ['Administrador', 'Usuário'],
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('sucesso', 'Usuário atualizado com sucesso.');

        $user->refresh();
        $this->assertSame('Graciela K.', $user->name);
        $this->assertTrue(Hash::check('senha-antiga-1', $user->password));
        $this->assertSame(['Administrador', 'Usuário'], $user->getRoleNames()->sort()->values()->all());
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'roles_changed',
            'description' => 'Papéis do usuário "Graciela K." alterados: [Usuário] → [Administrador, Usuário]',
        ]);
    }

    public function test_editing_with_no_roles_sent_removes_all_roles_and_can_change_password(): void
    {
        $user = User::factory()->create();
        $user->assignRole('Usuário');

        $this->actingAs($this->admin)
            ->put(route('users.update', $user), ['name' => $user->name, 'email' => $user->email, 'password' => 'nova-senha-123'])
            ->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertSame([], $user->getRoleNames()->all());
        $this->assertTrue(Hash::check('nova-senha-123', $user->password));
    }

    public function test_reordering_the_same_roles_does_not_log_a_role_change(): void
    {
        $user = User::factory()->create();
        $user->assignRole(['Administrador', 'Usuário']);

        $this->actingAs($this->admin)
            ->put(route('users.update', $user), ['name' => $user->name, 'email' => $user->email, 'roles' => ['Usuário', 'Administrador']])
            ->assertSessionHasNoErrors();

        $this->assertSame(0, AuditLog::where('event', 'roles_changed')->count());
    }

    public function test_deleting_a_user_audits_but_the_logged_user_cannot_delete_themselves(): void
    {
        $user = User::factory()->create(['name' => 'Graciela']);

        $this->actingAs($this->admin)->delete(route('users.destroy', $user))
            ->assertSessionHas('sucesso', 'Usuário excluído com sucesso.');
        $this->assertModelMissing($user);
        $this->assertDatabaseHas('audit_logs', ['event' => 'deleted', 'description' => 'Usuário "Graciela" excluído.']);

        $this->actingAs($this->admin)->delete(route('users.destroy', $this->admin))
            ->assertSessionHas('erro', 'Você não pode excluir o próprio usuário.');
        $this->assertModelExists($this->admin);
    }

    public function test_user_without_permission_cannot_list_or_change_users(): void
    {
        $usuario = User::factory()->create();
        $usuario->assignRole('Usuário');

        $this->actingAs($usuario)->get(route('users.index'))->assertForbidden();
        $this->actingAs($usuario)->post(route('users.store'), [])->assertForbidden();
        $this->actingAs($usuario)->put(route('users.update', $this->admin), [])->assertForbidden();
        $this->actingAs($usuario)->delete(route('users.destroy', $this->admin))->assertForbidden();
    }
}
