<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AclAndAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = User::factory()->create(['password' => bcrypt('password123')]);
        $user->assignRole('Administrador');

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password123'])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_user_cannot_login_with_invalid_credentials(): void
    {
        $user = User::factory()->create(['password' => bcrypt('password123')]);

        $this->from(route('login'))
            ->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong-password'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_administrador_can_access_user_management(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Administrador');

        $this->actingAs($admin)->get(route('users.index'))->assertOk();
    }

    public function test_usuario_cannot_access_user_management(): void
    {
        $user = User::factory()->create();
        $user->assignRole('Usuário');

        $this->actingAs($user)->get(route('users.index'))->assertForbidden();
    }

    public function test_usuario_can_manage_accounts(): void
    {
        $user = User::factory()->create();
        $user->assignRole('Usuário');

        $this->actingAs($user)->get(route('accounts.index'))->assertOk();

        $this->actingAs($user)
            ->from(route('accounts.index'))
            ->post(route('accounts.store'), ['name' => 'Conta Teste', 'type' => 'checking', 'active' => '1'])
            ->assertRedirect(route('accounts.index'));

        $this->assertDatabaseHas('accounts', ['name' => 'Conta Teste']);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_validation_errors_are_shown_in_portuguese(): void
    {
        $user = User::factory()->create();
        $user->assignRole('Usuário');

        $this->actingAs($user)
            ->post(route('accounts.store'), ['name' => '', 'type' => 'checking'])
            ->assertSessionHasErrors(['name' => 'O campo nome é obrigatório.']);
    }
}
