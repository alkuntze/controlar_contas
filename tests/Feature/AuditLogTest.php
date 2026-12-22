<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\Person;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->assignRole('Administrador');

        return $admin;
    }

    public function test_successful_login_is_logged(): void
    {
        $user = User::factory()->create(['password' => bcrypt('password123')]);
        $user->assignRole('Administrador');

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password123']);

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'login',
            'user_id' => $user->id,
        ]);
    }

    public function test_failed_login_is_logged_without_leaking_password(): void
    {
        $user = User::factory()->create(['password' => bcrypt('password123')]);

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong-password']);

        $log = AuditLog::where('event', 'login_failed')->first();

        $this->assertNotNull($log);
        $this->assertStringContainsString($user->email, $log->description);
        $this->assertStringNotContainsString('wrong-password', $log->description);
    }

    public function test_deleting_an_account_is_logged_with_a_snapshot(): void
    {
        $admin = $this->admin();
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);

        $this->actingAs($admin);

        $this->delete(route('accounts.destroy', $account));

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'deleted',
            'auditable_type' => Account::class,
            'auditable_id' => $account->id,
            'user_id' => $admin->id,
        ]);
    }

    public function test_updating_a_person_logs_old_and_new_values(): void
    {
        $admin = $this->admin();
        $person = Person::create(['name' => 'Alessandro', 'active' => true]);

        $this->actingAs($admin)
            ->put(route('people.update', $person), ['name' => 'Alessandro Leo', 'active' => true]);

        $log = AuditLog::where('event', 'updated')->where('auditable_id', $person->id)->first();

        $this->assertNotNull($log);
        $this->assertSame('Alessandro', $log->changes['name']['old']);
        $this->assertSame('Alessandro Leo', $log->changes['name']['new']);
    }

    public function test_user_password_is_never_stored_in_audit_log(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'Novo Usuário',
            'email' => 'novo@example.com',
            'password' => 'super-secret-password',
        ])->assertSessionHasNoErrors();

        $log = AuditLog::where('event', 'created')->where('description', 'like', '%Novo Usuário%')->first();

        $this->assertNotNull($log);
        $this->assertArrayNotHasKey('password', $log->changes);
        $this->assertStringNotContainsString('super-secret-password', json_encode($log->changes));
    }

    public function test_only_administrador_can_view_audit_log_screen(): void
    {
        $admin = $this->admin();
        $usuario = User::factory()->create();
        $usuario->assignRole('Usuário');

        $this->actingAs($admin)->get(route('audit-logs.index'))->assertOk();
        $this->actingAs($usuario)->get(route('audit-logs.index'))->assertForbidden();
    }

    public function test_audit_log_screen_filters_by_event_and_search(): void
    {
        $admin = $this->admin();

        AuditLog::create(['event' => 'login', 'description' => 'Login realizado com sucesso.', 'user_id' => $admin->id, 'created_at' => now()]);
        AuditLog::create(['event' => 'deleted', 'description' => 'Conta "BB-ALK" excluída.', 'user_id' => $admin->id, 'created_at' => now()]);

        $total = fn (array $filtros) => $this->actingAs($admin)
            ->get(route('audit-logs.index', $filtros))
            ->assertInertia(fn (Assert $page) => $page->component('audit-logs/index'))
            ->viewData('page')['props']['registros']['total'];

        $this->assertSame(2, $total([]));
        $this->assertSame(1, $total(['evento' => 'deleted']));
        $this->assertSame(1, $total(['busca' => 'BB-ALK']));
        $this->assertSame(0, $total(['evento' => 'login', 'busca' => 'BB-ALK']));
        $this->assertSame(2, $total(['usuario' => (string) $admin->id, 'data' => now()->format('Y-m-d')]));
        $this->assertSame(0, $total(['data' => now()->subDay()->format('Y-m-d')]));
    }
}
