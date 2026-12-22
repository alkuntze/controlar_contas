<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Category;
use App\Models\Person;
use App\Models\RecurringBill;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Painel (Inertia): KPIs, vencimentos, gráficos, carteiras e o que só o Administrador vê.
 */
class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private Account $conta;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-15 10:00:00');
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->conta = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);
    }

    private function usuario(string $papel = 'Administrador', ?int $pessoa = null): User
    {
        $user = User::factory()->create(['person_id' => $pessoa]);
        $user->assignRole($papel);

        return $user;
    }

    private function lancar(array $dados): Transaction
    {
        return Transaction::create([
            'type' => 'expense', 'account_id' => $this->conta->id, 'description' => 'X',
            'competency_date' => now()->startOfMonth(), 'amount' => 10, ...$dados,
        ]);
    }

    /** @return array<string, mixed> */
    private function props(?User $user = null, array $query = []): array
    {
        return $this->actingAs($user ?? $this->usuario())->get(route('dashboard', $query))
            ->assertOk()->viewData('page')['props'];
    }

    public function test_authenticated_user_sees_the_inertia_dashboard(): void
    {
        $this->lancar(['type' => 'income', 'description' => 'Salário', 'amount' => 5000]);

        $this->actingAs($this->usuario())->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('dashboard')
                ->where('competencia', '2026-12')
                ->where('administrador', true)
                ->where('vinculado', true)
                ->where('kpis.entradas', 5000));
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_changing_competency_updates_the_kpis(): void
    {
        $this->lancar(['type' => 'income', 'amount' => 5000]);
        $this->lancar(['type' => 'income', 'amount' => 3000, 'competency_date' => now()->subMonth()->startOfMonth()]);
        $admin = $this->usuario();

        $this->assertEquals(5000, $this->props($admin)['kpis']['entradas']);
        $this->assertEquals(3000, $this->props($admin, ['competencia' => '2026-11'])['kpis']['entradas']);
        $this->assertSame('2026-12', $this->props($admin, ['competencia' => 'lixo'])['competencia']);
    }

    public function test_tithe_offering_and_monthly_kpis(): void
    {
        $dizimo = Category::create(['name' => 'Dízimo']);
        $oferta = Category::create(['name' => 'Oferta']);
        $this->lancar(['category_id' => $dizimo->id, 'amount' => 572.50]);
        $this->lancar(['category_id' => $oferta->id, 'amount' => 114.50]);

        $kpis = $this->props()['kpis'];
        $this->assertEquals(572.5, $kpis['dizimo']);
        $this->assertEquals(114.5, $kpis['oferta']);
    }

    public function test_projected_expense_and_balance_use_pending_and_overdue_transactions(): void
    {
        $this->lancar(['type' => 'income', 'amount' => 1000]);
        $this->lancar(['description' => 'Aluguel (pago)', 'amount' => 300, 'paid_at' => now()]);
        $this->lancar(['description' => 'Internet (pendente)', 'amount' => 200]);

        // Saídas só o pago (300); previsão o pendente (200); saldo 700; saldo previsto 500.
        $kpis = $this->props()['kpis'];
        $this->assertEquals(300, $kpis['saidas']);
        $this->assertEquals(200, $kpis['previsao']);
        $this->assertEquals(700, $kpis['saldo']);
        $this->assertEquals(500, $kpis['saldoPrevisto']);
    }

    public function test_due_lists_split_overdue_today_and_next_30_days(): void
    {
        $this->lancar(['description' => 'Atrasada', 'due_date' => now()->subDays(3)]);
        $this->lancar(['description' => 'Hoje', 'due_date' => now()->startOfDay()]);
        $this->lancar(['description' => 'Semana que vem', 'due_date' => now()->addWeek()]);
        $this->lancar(['description' => 'Longe', 'due_date' => now()->addDays(45)]);
        $this->lancar(['description' => 'Paga', 'due_date' => now()->subDays(3), 'paid_at' => now()]);

        $v = $this->props()['vencimentos'];
        $this->assertSame(['Atrasada'], array_column($v['atrasadas'], 'description'));
        $this->assertSame(['Hoje'], array_column($v['hoje'], 'description'));
        $this->assertSame(['Semana que vem'], array_column($v['proximos'], 'description'));
    }

    public function test_trend_has_six_months_and_categories_sum_expenses(): void
    {
        $casa = Category::create(['name' => 'Casa']);
        $this->lancar(['category_id' => $casa->id, 'amount' => 100]);
        $this->lancar(['category_id' => $casa->id, 'amount' => 50, 'paid_at' => now()]);
        $this->lancar(['amount' => 20]);
        $this->lancar(['type' => 'income', 'amount' => 900, 'competency_date' => '2026-08-10']);

        $props = $this->props();

        $this->assertSame(['Jul/26', 'Ago/26', 'Set/26', 'Out/26', 'Nov/26', 'Dez/26'], array_column($props['tendencia'], 'mes'));
        $this->assertEquals(900, $props['tendencia'][1]['entradas']);
        $this->assertEquals(170, $props['tendencia'][5]['saidas']);
        $this->assertEqualsCanonicalizing([['nome' => 'Casa', 'valor' => 150.0], ['nome' => 'Sem categoria', 'valor' => 20.0]], $props['porCategoria']);
    }

    public function test_wallets_show_monthly_values_per_account_and_a_total_row(): void
    {
        $btg = Account::create(['name' => 'BTG-ALK', 'type' => 'checking']);

        // Mês anterior: infla só o saldo histórico, não a tabela Carteiras do mês.
        $this->lancar(['type' => 'income', 'amount' => 10000, 'competency_date' => now()->subMonth()->startOfMonth()]);
        $this->lancar(['type' => 'income', 'amount' => 2000]);
        $this->lancar(['amount' => 1700, 'paid_at' => now()]);
        $this->lancar(['type' => 'income', 'account_id' => $btg->id, 'amount' => 500]);

        $props = $this->props();

        $this->assertEquals([
            ['nome' => 'BB-ALK', 'entradas' => 2000, 'saidas' => 1700, 'saldo' => 300],
            ['nome' => 'BTG-ALK', 'entradas' => 500, 'saidas' => 0, 'saldo' => 500],
        ], $props['carteiras']);
        $this->assertEquals(['entradas' => 2500, 'saidas' => 1700, 'saldo' => 800], $props['carteirasTotal']);
        $this->assertEquals(10800, $props['kpis']['saldoTotal']);
        $this->assertEquals([['nome' => 'BB-ALK', 'valor' => 10300], ['nome' => 'BTG-ALK', 'valor' => 500]], $props['saldoPorConta']);
    }

    public function test_account_transfers_move_wallet_values_but_not_the_totals(): void
    {
        $nubank = Account::create(['name' => 'NUBANK-ALK', 'type' => 'checking']);
        $this->lancar(['type' => 'income', 'amount' => 5000]);
        $this->lancar(['type' => 'transfer', 'destination_account_id' => $nubank->id, 'amount' => 1500, 'paid_at' => now()]);

        $props = $this->props();

        $this->assertEquals([
            ['nome' => 'BB-ALK', 'entradas' => 5000, 'saidas' => 1500, 'saldo' => 3500],
            ['nome' => 'NUBANK-ALK', 'entradas' => 1500, 'saidas' => 0, 'saldo' => 1500],
        ], $props['carteiras']);
        // A movimentação não é entrada nem saída real: o Total e o saldo total não mudam.
        $this->assertEquals(['entradas' => 5000, 'saidas' => 0, 'saldo' => 5000], $props['carteirasTotal']);
        $this->assertEquals([['nome' => 'BB-ALK', 'valor' => 3500], ['nome' => 'NUBANK-ALK', 'valor' => 1500]], $props['saldoPorConta']);
        $this->assertEquals(5000, $props['kpis']['saldoTotal']);
    }

    public function test_pending_recurring_bills_are_the_active_ones_without_a_transaction_this_month(): void
    {
        $casa = Category::create(['name' => 'Casa']);
        $base = ['category_id' => $casa->id, 'account_id' => $this->conta->id, 'due_day' => 10, 'start_date' => '2026-01-01', 'default_amount' => 80];
        $pendente = RecurringBill::create([...$base, 'description' => 'Água', 'active' => true]);
        $lancada = RecurringBill::create([...$base, 'description' => 'Luz', 'active' => true]);
        RecurringBill::create([...$base, 'description' => 'Antiga', 'active' => false]);
        $this->lancar(['recurring_bill_id' => $lancada->id]);

        $this->assertSame([[
            'id' => $pendente->id, 'description' => 'Água', 'category_name' => 'Casa', 'due_day' => 10, 'default_amount' => 80.0,
        ]], $this->props()['recorrentesPendentes']);
    }

    public function test_usuario_only_sees_their_linked_person_and_no_admin_data(): void
    {
        $alessandro = Person::create(['name' => 'Alessandro']);
        $graci = Person::create(['name' => 'Graci']);
        $this->lancar(['type' => 'income', 'person_id' => $alessandro->id, 'amount' => 1000]);
        $this->lancar(['type' => 'income', 'person_id' => $graci->id, 'amount' => 2000]);

        $props = $this->props($this->usuario('Usuário', $alessandro->id));

        $this->assertFalse($props['administrador']);
        $this->assertTrue($props['vinculado']);
        $this->assertEquals(1000, $props['kpis']['entradas']);
        // Dados do sistema todo nem chegam ao navegador de quem não é Administrador.
        $this->assertArrayNotHasKey('saldoTotal', $props['kpis']);
        foreach (['carteiras', 'carteirasTotal', 'saldoPorConta', 'porPessoa', 'sistema'] as $chave) {
            $this->assertArrayNotHasKey($chave, $props);
        }
    }

    public function test_administrador_sees_expenses_by_person_and_system_counts(): void
    {
        $graci = Person::create(['name' => 'Graci']);
        $this->lancar(['person_id' => $graci->id, 'amount' => 40]);
        $this->lancar(['amount' => 60]);

        $props = $this->props();

        $this->assertEqualsCanonicalizing([['nome' => 'Graci', 'valor' => 40.0], ['nome' => 'Sem pessoa', 'valor' => 60.0]], $props['porPessoa']);
        $this->assertSame(['usuarios' => 1, 'papeis' => 2, 'permissoes' => 45], $props['sistema']);
    }

    public function test_usuario_without_linked_person_is_flagged_and_sees_nothing(): void
    {
        $this->lancar(['type' => 'income', 'amount' => 1000]);

        $props = $this->props($this->usuario('Usuário'));

        $this->assertFalse($props['vinculado']);
        $this->assertEquals(0, $props['kpis']['entradas']);
    }
}
