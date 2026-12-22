<?php

namespace Tests\Feature;

use App\Livewire\Transactions\Create as TransactionsCreate;
use App\Models\Account;
use App\Models\Transaction;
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

    public function test_pages_render_breadcrumbs(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Administrador');

        $this->actingAs($admin)->get(route('transactions.index'))
            ->assertOk()
            ->assertSee('Lançamentos');

        $this->actingAs($admin)->get(route('transactions.create'))
            ->assertOk()
            ->assertSeeInOrder(['Lançamentos', 'Novo lançamento']);
    }

    public function test_validation_errors_are_shown_in_portuguese(): void
    {
        $user = User::factory()->create();
        $user->assignRole('Usuário');

        $this->actingAs($user)
            ->post(route('accounts.store'), ['name' => '', 'type' => 'checking'])
            ->assertSessionHasErrors(['name' => 'O campo nome é obrigatório.']);
    }

    public function test_active_sidebar_item_is_highlighted(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Administrador');

        $response = $this->actingAs($admin)->get(route('transactions.index'));

        $response->assertOk();
        $response->assertSee('border-gold text-white', false);
    }

    public function test_sidebar_has_a_dashboard_link(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Administrador');

        $response = $this->actingAs($admin)->get(route('transactions.index'));

        $response->assertOk();
        $response->assertSeeInOrder(['href="'.route('dashboard').'"', 'Dashboard'], false);
    }

    public function test_pagination_text_is_shown_in_portuguese(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Administrador');

        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);

        foreach (range(1, 25) as $i) {
            Transaction::create([
                'type' => 'expense', 'account_id' => $account->id, 'description' => "Conta {$i}",
                'competency_date' => now(), 'amount' => 10,
            ]);
        }

        $response = $this->actingAs($admin)->get(route('transactions.index'));

        $response->assertOk();
        $response->assertSee('Mostrando');
        $response->assertSee('resultados');
        $response->assertDontSee('Showing');
        $response->assertDontSee('results');
    }

    public function test_transaction_amount_mask_is_parsed_to_decimal_on_save(): void
    {
        $user = User::factory()->create();
        $user->assignRole('Administrador');
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);

        Livewire::actingAs($user)
            ->test(TransactionsCreate::class)
            ->set('type', 'income')
            ->set('description', 'Salário Digisystem')
            ->set('account_id', $account->id)
            ->set('amount', '5.725,01')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('transactions.index'));

        $this->assertDatabaseHas('transactions', [
            'description' => 'Salário Digisystem',
            'amount' => 5725.01,
        ]);
    }

    public function test_transactions_listing_shows_status_badges_and_new_columns(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Administrador');
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);

        Transaction::create([
            'type' => 'expense', 'account_id' => $account->id, 'description' => 'Dízimo VR',
            'competency_date' => now(), 'due_date' => now()->subDay(), 'amount' => 81.90,
            'installment_number' => 2, 'installment_total' => 5,
        ]);

        $response = $this->actingAs($admin)->get(route('transactions.index'));

        $response->assertOk();
        $response->assertSee('Vencimento');
        $response->assertSee('Pagamento');
        $response->assertSee('Parcela');
        $response->assertSee('Status');
        $response->assertSee('2/5');
        $response->assertSee('Atrasado');
        $response->assertSee('bg-red-100 text-red-800', false);
    }
}
