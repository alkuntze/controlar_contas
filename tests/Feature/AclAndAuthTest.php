<?php

namespace Tests\Feature;

use App\Livewire\Accounts\Create as AccountsCreate;
use App\Livewire\Accounts\Index as AccountsIndex;
use App\Livewire\Auth\Login;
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

    public function test_pages_render_breadcrumbs(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Administrador');

        $this->actingAs($admin)->get(route('accounts.index'))
            ->assertOk()
            ->assertSee('Contas');

        $this->actingAs($admin)->get(route('accounts.create'))
            ->assertOk()
            ->assertSeeInOrder(['Contas', 'Nova conta']);
    }

    public function test_account_listing_shows_translated_type_label(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Administrador');

        Account::create(['name' => 'BB-ALK', 'type' => 'checking']);

        $this->actingAs($admin)->get(route('accounts.index'))
            ->assertOk()
            ->assertSee('Conta corrente')
            // A palavra crua só pode aparecer como valor de <option> do filtro
            // (value="checking"), nunca como texto exibido na tabela (>checking<).
            ->assertDontSee('>checking<', false);
    }

    public function test_validation_errors_are_shown_in_portuguese(): void
    {
        $user = User::factory()->create();
        $user->assignRole('Usuário');

        $errors = Livewire::actingAs($user)
            ->test(AccountsCreate::class)
            ->set('name', '')
            ->call('save')
            ->assertHasErrors(['name' => 'required'])
            ->errors();

        $this->assertSame('O campo nome é obrigatório.', $errors->first('name'));
    }

    public function test_active_sidebar_item_is_highlighted(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Administrador');

        $response = $this->actingAs($admin)->get(route('accounts.index'));

        $response->assertOk();
        $response->assertSee('border-gold text-white', false);
    }

    public function test_sidebar_has_a_dashboard_link(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Administrador');

        $response = $this->actingAs($admin)->get(route('accounts.index'));

        $response->assertOk();
        $response->assertSeeInOrder(['href="'.route('dashboard').'"', 'Dashboard'], false);
    }

    public function test_pagination_text_is_shown_in_portuguese(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Administrador');

        foreach (range(1, 20) as $i) {
            Account::create(['name' => "Conta {$i}", 'type' => 'checking']);
        }

        $response = $this->actingAs($admin)->get(route('accounts.index'));

        $response->assertOk();
        $response->assertSee('Mostrando');
        $response->assertSee('resultados');
        $response->assertDontSee('Showing');
        $response->assertDontSee('results');
    }

    public function test_account_deletion_uses_sweetalert_confirmation_and_dispatches_toast(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Administrador');
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);

        Livewire::actingAs($admin)
            ->test(AccountsIndex::class)
            ->assertSeeHtml('confirmAction(')
            ->assertDontSeeHtml('wire:confirm')
            ->call('delete', $account->id)
            ->assertDispatched('toast', message: 'Conta excluída com sucesso.', icon: 'success');

        $this->assertSoftDeleted($account);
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
