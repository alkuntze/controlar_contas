<?php

namespace Tests\Feature;

use App\Livewire\Dashboard;
use App\Models\Account;
use App\Models\Category;
use App\Models\Person;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_authenticated_user_can_view_the_dashboard(): void
    {
        $user = User::factory()->create();
        $user->assignRole('Administrador');

        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);
        $category = Category::create(['name' => 'Salário']);

        Transaction::create([
            'type' => 'income',
            'account_id' => $account->id,
            'category_id' => $category->id,
            'description' => 'Salário',
            'competency_date' => now()->startOfMonth(),
            'amount' => 5000,
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Entradas do mês');
        $response->assertSee('5.000,00', false);
    }

    public function test_changing_competency_updates_the_kpis(): void
    {
        $user = User::factory()->create();
        $user->assignRole('Administrador');

        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);

        Transaction::create([
            'type' => 'income', 'account_id' => $account->id,
            'description' => 'Salário de setembro', 'competency_date' => now()->startOfMonth(),
            'amount' => 5000,
        ]);
        Transaction::create([
            'type' => 'income', 'account_id' => $account->id,
            'description' => 'Salário de agosto', 'competency_date' => now()->subMonth()->startOfMonth(),
            'amount' => 3000,
        ]);

        $component = Livewire::actingAs($user)->test(Dashboard::class);

        $this->assertSame(5000.0, $component->viewData('income'));

        $component->set('competency', now()->subMonth()->format('Y-m'));

        $this->assertSame(3000.0, $component->viewData('income'));
    }

    public function test_usuario_without_admin_permissions_does_not_see_admin_section(): void
    {
        $user = User::factory()->create();
        $user->assignRole('Usuário');

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertDontSee('Usuários');
        $response->assertDontSee('Permissões');
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_dashboard_shows_tithe_and_offering_totals_for_the_current_month(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Administrador');

        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);
        $tithe = Category::create(['name' => 'Dízimo']);
        $offering = Category::create(['name' => 'Oferta']);

        Transaction::create([
            'type' => 'expense', 'account_id' => $account->id, 'category_id' => $tithe->id,
            'description' => 'Dízimo', 'competency_date' => now()->startOfMonth(), 'amount' => 572.50,
        ]);
        Transaction::create([
            'type' => 'expense', 'account_id' => $account->id, 'category_id' => $offering->id,
            'description' => 'Oferta', 'competency_date' => now()->startOfMonth(), 'amount' => 114.50,
        ]);

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Dízimo do mês');
        $response->assertSee('R$ -572,50', false);
        $response->assertSee('Oferta do mês');
        $response->assertSee('R$ -114,50', false);
    }

    public function test_expense_kpis_are_shown_in_red_and_negative(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Administrador');

        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);
        $category = Category::create(['name' => 'Aluguel']);

        Transaction::create([
            'type' => 'expense', 'account_id' => $account->id, 'category_id' => $category->id,
            'description' => 'Aluguel', 'competency_date' => now()->startOfMonth(), 'amount' => 1700,
        ]);

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('R$ -1.700,00', false);
        $response->assertSee('text-red-700', false);
    }

    public function test_projected_expense_and_balance_use_pending_and_overdue_transactions(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Administrador');

        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);
        $category = Category::create(['name' => 'Salário']);

        Transaction::create([
            'type' => 'income', 'account_id' => $account->id, 'category_id' => $category->id,
            'description' => 'Salário', 'competency_date' => now()->startOfMonth(), 'amount' => 1000,
        ]);
        Transaction::create([
            'type' => 'expense', 'account_id' => $account->id, 'category_id' => $category->id,
            'description' => 'Aluguel (pago)', 'competency_date' => now()->startOfMonth(), 'amount' => 300,
            'paid_at' => now(),
        ]);
        Transaction::create([
            'type' => 'expense', 'account_id' => $account->id, 'category_id' => $category->id,
            'description' => 'Internet (pendente)', 'competency_date' => now()->startOfMonth(), 'amount' => 200,
        ]);

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertOk();
        // Saídas do mês só soma o que já foi pago (300); a previsão isola o que
        // ainda está pendente/atrasado (200). Saldo do mês = 1000 - 300 = 700;
        // saldo previsto desconta a previsão: 700 - 200 = 500.
        $response->assertSee('R$ -300,00', false);
        $response->assertSee('Previsão de saídas');
        $response->assertSee('R$ -200,00', false);
        $response->assertSee('Saldo previsto');
        $response->assertSee('R$ 500,00', false);
    }

    public function test_wallets_table_shows_monthly_income_expense_and_balance_per_account(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Administrador');

        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);
        $category = Category::create(['name' => 'Aluguel']);

        Transaction::create([
            'type' => 'income', 'account_id' => $account->id, 'category_id' => $category->id,
            'description' => 'Salário', 'competency_date' => now()->startOfMonth(), 'amount' => 2000,
        ]);
        Transaction::create([
            'type' => 'expense', 'account_id' => $account->id, 'category_id' => $category->id,
            'description' => 'Aluguel', 'competency_date' => now()->startOfMonth(), 'amount' => 1700,
            'paid_at' => now(),
        ]);

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Carteiras');
        $response->assertSeeInOrder(['BB-ALK', '2.000,00', '-1.700,00', 'R$ 300,00'], false);
    }

    public function test_wallets_table_shows_a_total_row_summing_all_accounts(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Administrador');

        $accountA = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);
        $accountB = Account::create(['name' => 'BTG-ALK', 'type' => 'checking']);

        Transaction::create([
            'type' => 'income', 'account_id' => $accountA->id,
            'description' => 'Salário', 'competency_date' => now()->startOfMonth(), 'amount' => 2000,
        ]);
        Transaction::create([
            'type' => 'expense', 'account_id' => $accountA->id,
            'description' => 'Aluguel', 'competency_date' => now()->startOfMonth(), 'amount' => 1700,
            'paid_at' => now(),
        ]);
        Transaction::create([
            'type' => 'income', 'account_id' => $accountB->id,
            'description' => 'Freela', 'competency_date' => now()->startOfMonth(), 'amount' => 500,
        ]);

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertOk();
        // Total: Entradas 2500,00 (2000+500), Saídas -1.700,00, Saldo 800,00.
        $response->assertSeeInOrder(['Total', '2.500,00', '-1.700,00', 'R$ 800,00'], false);
    }

    public function test_wallets_table_saldo_is_monthly_income_minus_expense_not_the_historical_balance(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Administrador');

        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);
        $category = Category::create(['name' => 'Aluguel']);

        // Mês anterior: entrada grande que infla o saldo histórico acumulado da conta.
        Transaction::create([
            'type' => 'income', 'account_id' => $account->id, 'category_id' => $category->id,
            'description' => 'Salário de setembro', 'competency_date' => now()->subMonth()->startOfMonth(), 'amount' => 10000,
        ]);

        // Mês atual: entradas e saídas menores.
        Transaction::create([
            'type' => 'income', 'account_id' => $account->id, 'category_id' => $category->id,
            'description' => 'Salário', 'competency_date' => now()->startOfMonth(), 'amount' => 2000,
        ]);
        Transaction::create([
            'type' => 'expense', 'account_id' => $account->id, 'category_id' => $category->id,
            'description' => 'Aluguel', 'competency_date' => now()->startOfMonth(), 'amount' => 1700,
            'paid_at' => now(),
        ]);

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertOk();
        // Saldo histórico acumulado seria 10000 + 2000 - 1700 = 10.300,00 (ainda aparece
        // no card "Saldo total em contas" e no gráfico "Saldo por conta"), mas o Saldo
        // da tabela Carteiras deve ser só Entradas do mês - Saídas do mês = 300,00.
        $response->assertSeeInOrder(['BB-ALK', '2.000,00', '-1.700,00', 'R$ 300,00'], false);
    }

    public function test_account_transfer_moves_balance_between_accounts_without_changing_the_total(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Administrador');

        $origin = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);
        $destination = Account::create(['name' => 'NUBANK-ALK', 'type' => 'checking']);

        Transaction::create([
            'type' => 'income', 'account_id' => $origin->id,
            'description' => 'Salário', 'competency_date' => now()->startOfMonth(), 'amount' => 5000,
        ]);
        Transaction::create([
            'type' => 'transfer', 'account_id' => $origin->id, 'destination_account_id' => $destination->id,
            'description' => 'Reforço de caixa', 'competency_date' => now()->startOfMonth(), 'amount' => 1500,
            'paid_at' => now(),
        ]);

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertOk();
        // Saldo histórico por conta (gráfico "Saldo por conta"): BB-ALK = 5000 - 1500 = 3500,
        // NUBANK-ALK = 1500. "Saldo total em contas" não muda: a soma continua 5000, porque
        // a transferência só move dinheiro entre contas, não cria nem destrói patrimônio.
        $response->assertSee("JSON.parse('[3500,1500]')", false);
        $response->assertSee('5.000,00', false);
    }

    public function test_wallets_table_entradas_saidas_reflect_account_transfers(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Administrador');

        $origin = Account::create(['name' => 'BTG-ALK', 'type' => 'checking']);
        $destination = Account::create(['name' => 'SANTANDER', 'type' => 'checking']);

        Transaction::create([
            'type' => 'transfer', 'account_id' => $origin->id, 'destination_account_id' => $destination->id,
            'description' => 'Ajuste de saldo', 'competency_date' => now()->startOfMonth(), 'amount' => 1200,
            'paid_at' => now(),
        ]);

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertOk();
        // BTG-ALK: Saídas inclui a transferência enviada (-1.200,00), Saldo -1.200,00.
        // SANTANDER: Entradas inclui a transferência recebida (1.200,00), Saldo 1.200,00.
        $response->assertSeeInOrder(['BTG-ALK', '0,00', '-1.200,00', 'R$ -1.200,00'], false);
        $response->assertSeeInOrder(['SANTANDER', '1.200,00', '0,00', 'R$ 1.200,00'], false);
        // A linha Total NÃO deve contar a transferência (sem ela não houve nenhuma
        // entrada/saída real no sistema, só dinheiro mudando de conta): Entradas e
        // Saídas do Total ficam zeradas, não "1.200,00"/"-1.200,00".
        $response->assertSeeInOrder(['Total', '0,00', '0,00', 'R$ 0,00'], false);
    }

    public function test_expenses_by_person_and_account_balance_charts_format_axis_numbers(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Administrador');

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertOk();
        // "Gastos por pessoa" (bar vertical) precisa formatar o eixo Y.
        $response->assertSeeInOrder([
            "series: [{ name: 'Gasto'",
            "yaxis: { labels: { formatter: (v) => 'R\$ ' + Number(v).toLocaleString('pt-BR', { minimumFractionDigits: 2 }) } }",
        ], false);
        // "Saldo por conta" (bar horizontal) precisa formatar o eixo X (que carrega os valores nesse tipo de gráfico).
        $response->assertSeeInOrder([
            "series: [{ name: 'Saldo'",
            "labels: { formatter: (v) => 'R\$ ' + Number(v).toLocaleString('pt-BR', { minimumFractionDigits: 2 }) } },",
        ], false);
    }

    public function test_usuario_only_sees_transactions_from_their_linked_person(): void
    {
        $alessandro = Person::create(['name' => 'Alessandro']);
        $graci = Person::create(['name' => 'Graci']);

        $user = User::factory()->create(['person_id' => $alessandro->id]);
        $user->assignRole('Usuário');

        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);
        $category = Category::create(['name' => 'Salário']);

        Transaction::create([
            'type' => 'income', 'person_id' => $alessandro->id, 'account_id' => $account->id,
            'category_id' => $category->id, 'description' => 'Salário Alessandro',
            'competency_date' => now()->startOfMonth(), 'amount' => 1000,
        ]);
        Transaction::create([
            'type' => 'income', 'person_id' => $graci->id, 'account_id' => $account->id,
            'category_id' => $category->id, 'description' => 'Salário Graci',
            'competency_date' => now()->startOfMonth(), 'amount' => 2000,
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('1.000,00', false);
        $response->assertDontSee('3.000,00', false);
    }

    public function test_usuario_without_linked_person_sees_warning_message(): void
    {
        $user = User::factory()->create(['person_id' => null]);
        $user->assignRole('Usuário');

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('ainda não está vinculada a uma pessoa');
    }

    public function test_usuario_does_not_see_sensitive_account_balance_chart(): void
    {
        $user = User::factory()->create();
        $user->assignRole('Usuário');

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertDontSee('Saldo por conta');
        $response->assertDontSee('Saldo total em contas');
        $response->assertDontSee('Gastos por pessoa');
    }
}
