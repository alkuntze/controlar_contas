<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Base do SPA (Inertia + React): telas de autenticação, props compartilhadas e páginas de erro.
 */
class SpaInfraTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_auth_screens_are_inertia_pages(): void
    {
        $this->get(route('login'))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('auth/login')
            ->where('canResetPassword', true)
            ->missing('canRegister')
            ->where('versao', config('app.version')));

        $this->get(route('password.request'))->assertOk()->assertInertia(fn (Assert $page) => $page->component('auth/forgot-password'));
        $this->get(route('password.reset', ['token' => 'abc', 'email' => 'a@b.com']))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('auth/reset-password')->where('token', 'abc')->where('email', 'a@b.com'));
    }

    public function test_inertia_login_goes_to_the_dashboard_without_a_full_reload(): void
    {
        $user = User::factory()->create(['password' => bcrypt('password123')]);

        $this->withHeaders(['X-Inertia' => 'true'])
            ->post(route('login.store'), ['email' => $user->email, 'password' => 'password123'])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_public_registration_is_closed(): void
    {
        // Só o Administrador cria usuários (tela Usuários): não há cadastro aberto.
        $this->assertFalse(Route::has('register'));
        $this->assertFalse(Route::has('register.store'));

        $this->get('/register')->assertNotFound();
        $this->post('/register', [
            'name' => 'Maria',
            'email' => 'maria@exemplo.com.br',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertNotFound();

        $this->assertDatabaseMissing('users', ['email' => 'maria@exemplo.com.br']);
        $this->assertGuest();
    }

    public function test_shared_props_carry_user_permissions_roles_and_version(): void
    {
        Route::middleware('web')->get('/_teste-inertia', fn () => inertia('erro', ['status' => 404]));

        $user = User::factory()->create();
        $user->assignRole('Usuário');

        $this->actingAs($user)->get('/_teste-inertia')->assertInertia(fn (Assert $page) => $page
            ->where('auth.user.email', $user->email)
            ->where('auth.papeis', ['Usuário'])
            ->where('auth.permissoes', fn ($permissoes) => collect($permissoes)->contains('view_any_transactions')
                && ! collect($permissoes)->contains('view_any_users'))
            ->missing('auth.user.password')
            ->where('versao', config('app.version')));
    }

    public function test_not_found_and_forbidden_render_the_spa_error_page(): void
    {
        $this->get('/pagina-que-nao-existe')->assertNotFound()
            ->assertInertia(fn (Assert $page) => $page->component('erro')->where('status', 404));

        $user = User::factory()->create();
        $user->assignRole('Usuário');

        $this->actingAs($user)->get(route('users.index'))->assertForbidden()
            ->assertInertia(fn (Assert $page) => $page->component('erro')->where('status', 403));
    }

    public function test_expired_session_on_login_goes_back_to_login_with_a_message(): void
    {
        Route::middleware('web')->post('/_teste-419', fn () => abort(419));

        $this->post('/_teste-419')
            ->assertRedirect(route('login'))
            ->assertSessionHas('erro', 'Sua sessão expirou. Entre de novo.');
    }
}
