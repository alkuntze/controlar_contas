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

        $this->withoutVite();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_auth_screens_are_inertia_pages(): void
    {
        $this->get(route('login'))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('auth/login')
            ->where('canResetPassword', true)
            ->where('canRegister', true)
            ->where('versao', config('app.version')));

        $this->get(route('register'))->assertOk()->assertInertia(fn (Assert $page) => $page->component('auth/register'));
        $this->get(route('password.request'))->assertOk()->assertInertia(fn (Assert $page) => $page->component('auth/forgot-password'));
        $this->get(route('password.reset', ['token' => 'abc', 'email' => 'a@b.com']))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('auth/reset-password')->where('token', 'abc')->where('email', 'a@b.com'));
    }

    public function test_inertia_login_forces_a_full_visit_while_the_dashboard_is_livewire(): void
    {
        $user = User::factory()->create(['password' => bcrypt('password123')]);

        $this->withHeaders(['X-Inertia' => 'true'])
            ->post(route('login.store'), ['email' => $user->email, 'password' => 'password123'])
            ->assertStatus(409)
            ->assertHeader('X-Inertia-Location', route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_registration_creates_a_user_with_the_basic_role(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Maria',
            'email' => 'maria@exemplo.com.br',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('dashboard'));

        $user = User::where('email', 'maria@exemplo.com.br')->firstOrFail();
        $this->assertTrue($user->hasRole('Usuário'));
        $this->assertAuthenticatedAs($user);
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
