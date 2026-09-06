<?php

namespace Tests\Feature;

use App\Livewire\Accounts\Create as AccountsCreate;
use App\Livewire\Auth\Login;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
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

        Livewire::test(Login::class)
            ->set('email', $user->email)
            ->set('password', 'password123')
            ->call('login')
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_user_cannot_login_with_invalid_credentials(): void
    {
        $user = User::factory()->create(['password' => bcrypt('password123')]);

        Livewire::test(Login::class)
            ->set('email', $user->email)
            ->set('password', 'wrong-password')
            ->call('login')
            ->assertHasErrors('email');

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

        Livewire::actingAs($user)
            ->test(AccountsCreate::class)
            ->set('name', 'Conta Teste')
            ->set('type', 'checking')
            ->call('save')
            ->assertRedirect(route('accounts.index'));

        $this->assertDatabaseHas('accounts', ['name' => 'Conta Teste']);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }
}
