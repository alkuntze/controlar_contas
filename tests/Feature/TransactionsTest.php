<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Person;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Tela Lançamentos no SPA (Inertia): filtros, ordenação, agrupamento, totais, exportação,
 * criar/editar/excluir em modal e a restrição de edição de lançamentos pagos.
 */
class TransactionsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Account $conta;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-15 10:00:00');
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('Administrador');
        $this->conta = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);
    }

    private function lancar(array $dados): Transaction
    {
        return Transaction::create([
            'type' => 'expense', 'account_id' => $this->conta->id,
            'competency_date' => now(), 'amount' => 10, ...$dados,
        ]);
    }

    /** @return array<string, mixed> */
    private function props(array $query = [], ?User $user = null): array
    {
        return $this->actingAs($user ?? $this->admin)->get(route('transactions.index', $query))
            ->assertOk()->viewData('page')['props'];
    }

    /** @return list<string> */
    private function descricoes(array $query = []): array
    {
        return array_column($this->props($query)['lancamentos']['data'], 'description');
    }

    public function test_listing_renders_the_inertia_page_with_rows_and_options(): void
    {
        $destino = Account::create(['name' => 'NUBANK', 'type' => 'checking']);
        $this->lancar([
            'description' => 'Dízimo VR', 'due_date' => now()->subDay(), 'amount' => 81.90,
            'installment_number' => 2, 'installment_total' => 5,
        ]);
        $this->lancar(['type' => 'transfer', 'description' => 'Reforço', 'destination_account_id' => $destino->id, 'paid_at' => now()]);

        $this->actingAs($this->admin)->get(route('transactions.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('transactions/index')
                ->where('mesAtual', '2026-12')
                ->where('filtros.competencia', '2026-12')
                ->where('grupos', null)
                ->where('editaPagos', true)
                ->where('recorrente', null)
                ->where('opcoes.contas.0', ['value' => $this->conta->id, 'label' => 'BB-ALK'])
                ->where('dizimo.geral', ['dizimo' => 10, 'oferta' => 2])
                ->has('lancamentos.data.0', fn (Assert $l) => $l
                    ->where('description', 'Dízimo VR')
                    ->where('amount', 81.9)
                    ->where('installment_number', 2)
                    ->where('installment_total', 5)
                    ->where('status', 'overdue')
                    ->where('status_label', 'Atrasado')
                    ->where('type_label', 'Saída')
                    ->where('due_date', '2026-12-14')
                    ->etc())
                ->where('lancamentos.data.1.status_label', 'Concluída')
                ->where('lancamentos.data.1.type_label', 'Movimentação de conta')
                ->where('lancamentos.data.1.destination_account_name', 'NUBANK'));
    }

    public function test_defaults_to_the_current_month_and_todas_shows_every_month(): void
    {
        $this->lancar(['description' => 'Deste mês']);
        $this->lancar(['description' => 'Mês passado', 'competency_date' => now()->subMonth()]);

        $this->assertSame(['Deste mês'], $this->descricoes());
        $this->assertSame(['Mês passado'], $this->descricoes(['competencia' => '2026-11']));
        $this->assertEqualsCanonicalizing(['Deste mês', 'Mês passado'], $this->descricoes(['competencia' => 'todas']));
        // Competência inválida volta para o mês atual.
        $this->assertSame(['Deste mês'], $this->descricoes(['competencia' => '2026-13']));
    }

    public function test_filters_by_type_status_person_account_category_and_due_date(): void
    {
        $outra = Account::create(['name' => 'NUBANK', 'type' => 'checking']);
        $categoria = Category::create(['name' => 'Aluguel']);
        $pessoa = Person::create(['name' => 'Alessandro']);

        $this->lancar([
            'category_id' => $categoria->id, 'person_id' => $pessoa->id, 'description' => 'Aluguel',
            'due_date' => now()->subDay(), 'amount' => 1700,
        ]);
        $this->lancar(['type' => 'income', 'account_id' => $outra->id, 'description' => 'Salário', 'amount' => 5000]);
        $this->lancar(['description' => 'Água', 'due_date' => '2026-12-03']);

        $this->assertEqualsCanonicalizing(['Aluguel', 'Água'], $this->descricoes(['tipo' => 'expense']));
        $this->assertSame(['Aluguel'], $this->descricoes(['status' => 'overdue', 'venc_de' => '2026-12-10']));
        $this->assertSame(['Aluguel'], $this->descricoes(['pessoa' => $pessoa->id]));
        $this->assertSame(['Salário'], $this->descricoes(['conta' => $outra->id]));
        $this->assertSame(['Aluguel'], $this->descricoes(['categoria' => $categoria->id]));
        $this->assertSame(['Água'], $this->descricoes(['venc_de' => '2026-12-01', 'venc_ate' => '2026-12-05']));
    }

    public function test_filters_by_paid_and_received_status_separately(): void
    {
        $this->lancar(['description' => 'Aluguel', 'paid_at' => now()]);
        $this->lancar(['type' => 'income', 'description' => 'Salário', 'paid_at' => now()]);
        $this->lancar(['description' => 'Pendente']);

        $this->assertSame(['Aluguel'], $this->descricoes(['status' => 'paid']));
        $this->assertSame(['Salário'], $this->descricoes(['status' => 'received']));
        $this->assertSame(['Pendente'], $this->descricoes(['status' => 'pending']));
    }

    public function test_default_order_is_overdue_then_pending_then_paid_and_columns_sort(): void
    {
        $this->lancar(['description' => 'Pago antigo', 'due_date' => now()->subDays(10), 'paid_at' => now()->subDays(9), 'amount' => 10]);
        $this->lancar(['description' => 'Atrasado recente', 'due_date' => now()->subDay(), 'amount' => 20]);
        $this->lancar(['description' => 'Atrasado antigo', 'due_date' => now()->subDays(5), 'amount' => 30]);
        $this->lancar(['description' => 'Pendente futuro', 'due_date' => now()->addDays(5), 'amount' => 40]);

        $this->assertSame(['Atrasado antigo', 'Atrasado recente', 'Pendente futuro', 'Pago antigo'], $this->descricoes());

        $valores = fn (array $q) => array_column($this->props($q)['lancamentos']['data'], 'amount');
        $this->assertSame([10.0, 20.0, 30.0, 40.0], $valores(['ordem' => 'amount']));
        $this->assertSame([40.0, 30.0, 20.0, 10.0], $valores(['ordem' => 'amount', 'direcao' => 'desc']));

        $this->assertSame(
            ['Atrasado antigo', 'Atrasado recente', 'Pago antigo', 'Pendente futuro'],
            $this->descricoes(['ordem' => 'description']),
        );
    }

    public function test_sorting_by_a_related_column_keeps_every_row(): void
    {
        $pessoa = Person::create(['name' => 'Zeca']);
        $this->lancar(['description' => 'Com pessoa', 'person_id' => $pessoa->id]);
        $this->lancar(['description' => 'Sem pessoa']);

        $this->assertCount(2, $this->descricoes(['ordem' => 'person']));
        $this->assertCount(2, $this->descricoes(['ordem' => 'category', 'direcao' => 'desc']));
        $this->assertCount(2, $this->descricoes(['ordem' => 'account']));
    }

    public function test_grouping_by_category_has_subtotals_no_pagination_and_sem_categoria_last(): void
    {
        $comida = Category::create(['name' => 'Alimentação']);
        $utilidades = Category::create(['name' => 'Utilidades']);

        $this->lancar(['category_id' => $comida->id, 'description' => 'Mercado', 'amount' => 100]);
        $this->lancar(['category_id' => $comida->id, 'description' => 'Padaria', 'amount' => 50]);
        $this->lancar(['category_id' => $comida->id, 'type' => 'income', 'description' => 'Reembolso', 'amount' => 20]);
        $this->lancar(['category_id' => $utilidades->id, 'description' => 'Água', 'amount' => 80]);
        $this->lancar(['category_id' => null, 'description' => 'Diversos', 'amount' => 10]);
        for ($i = 1; $i <= 30; $i++) {
            $this->lancar(['category_id' => $utilidades->id, 'description' => "Item {$i}", 'amount' => 1]);
        }

        $props = $this->props(['agrupar' => '1']);

        $this->assertNull($props['lancamentos']);
        $this->assertSame(['Alimentação', 'Utilidades', 'Sem categoria'], array_column($props['grupos'], 'categoria'));
        $this->assertEqualsWithDelta(-130.0, $props['grupos'][0]['total'], 0.001);
        $this->assertCount(3, $props['grupos'][0]['itens']);
        $this->assertCount(31, $props['grupos'][1]['itens']);
        $this->assertEqualsWithDelta(-110.0, $props['grupos'][1]['total'], 0.001);
    }

    public function test_totals_exclude_transfers_and_respect_filters(): void
    {
        $destino = Account::create(['name' => 'NUBANK', 'type' => 'checking']);
        $this->lancar(['type' => 'income', 'description' => 'Salário', 'amount' => 5000]);
        $this->lancar(['description' => 'Aluguel (pago)', 'amount' => 1700, 'paid_at' => now()]);
        $this->lancar(['description' => 'Água (pendente)', 'amount' => 150]);
        $this->lancar(['type' => 'transfer', 'description' => 'Reforço', 'destination_account_id' => $destino->id, 'amount' => 1000, 'paid_at' => now()]);

        $this->assertSame(['entradas' => 5000.0, 'saidas' => 1700.0, 'previsao' => 150.0, 'saldo' => 3300.0], $this->props()['totais']);
        $this->assertSame(['entradas' => 0.0, 'saidas' => 1700.0, 'previsao' => 150.0, 'saldo' => -1700.0], $this->props(['tipo' => 'expense'])['totais']);
    }

    public function test_exports_pdf_and_excel_with_the_same_filters(): void
    {
        $this->lancar(['type' => 'income', 'description' => 'Salário', 'amount' => 5000]);

        $this->actingAs($this->admin)->get(route('transactions.export.pdf'))
            ->assertOk()->assertDownload('lancamentos-2026-12.pdf');
        $this->actingAs($this->admin)->get(route('transactions.export.pdf', ['competencia' => 'todas', 'agrupar' => '1']))
            ->assertOk()->assertDownload('lancamentos-todos.pdf');
        $this->actingAs($this->admin)->get(route('transactions.export.excel', ['competencia' => '2026-11']))
            ->assertOk()->assertDownload('lancamentos-2026-11.xlsx');
        $this->actingAs($this->admin)->get(route('transactions.export.excel', ['agrupar' => '1']))
            ->assertOk()->assertDownload('lancamentos-2026-12.xlsx');
    }

    public function test_creating_an_expense_parses_the_money_mask_and_audits(): void
    {
        $this->actingAs($this->admin)->from(route('transactions.index'))
            ->post(route('transactions.store'), [
                'type' => 'expense', 'description' => 'Salário Digisystem', 'account_id' => $this->conta->id,
                'amount' => '5.725,01', 'competency_date' => '2026-12-01', 'person_id' => '', 'category_id' => '',
                'due_date' => '', 'paid_at' => '', 'installment_number' => '', 'installment_total' => '', 'notes' => '',
            ])
            ->assertRedirect(route('transactions.index'))
            ->assertSessionHas('sucesso', 'Lançamento criado com sucesso.');

        $lancamento = Transaction::sole();
        $this->assertSame('5725.01', $lancamento->amount);
        $this->assertNull($lancamento->person_id);
        $this->assertNull($lancamento->due_date);
        $this->assertSame(1, AuditLog::where('event', 'created')->where('auditable_id', $lancamento->id)->count());
    }

    public function test_validation_messages_are_in_portuguese(): void
    {
        $this->actingAs($this->admin)
            ->post(route('transactions.store'), ['type' => 'expense', 'amount' => '12.3', 'competency_date' => ''])
            ->assertSessionHasErrors([
                'description' => 'O campo descrição é obrigatório.',
                'account_id' => 'O campo conta é obrigatório.',
                'amount' => 'Informe o valor no formato 1.234,56.',
                'competency_date' => 'O campo competência é obrigatório.',
            ]);
    }

    public function test_editing_updates_and_audits(): void
    {
        $lancamento = $this->lancar(['description' => 'Água', 'amount' => 87.60]);

        $this->actingAs($this->admin)
            ->put(route('transactions.update', $lancamento), [
                'type' => 'expense', 'description' => 'Água Renegociada', 'account_id' => $this->conta->id,
                'amount' => '90,00', 'competency_date' => '2026-12-01',
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('sucesso', 'Lançamento atualizado com sucesso.');

        $this->assertDatabaseHas('transactions', ['id' => $lancamento->id, 'description' => 'Água Renegociada', 'amount' => 90]);
        $this->assertDatabaseHas('audit_logs', ['event' => 'updated', 'auditable_id' => $lancamento->id]);
    }

    public function test_only_administrador_can_edit_a_paid_transaction(): void
    {
        $pago = $this->lancar(['description' => 'Água', 'paid_at' => now()]);
        $aberto = $this->lancar(['description' => 'Luz']);
        $usuario = User::factory()->create();
        $usuario->assignRole('Usuário');
        $dados = ['type' => 'expense', 'description' => 'Alterado', 'account_id' => $this->conta->id, 'amount' => '10,00', 'competency_date' => '2026-12-01'];

        $this->assertFalse($this->props([], $usuario)['editaPagos']);

        $this->actingAs($usuario)->put(route('transactions.update', $pago), $dados)->assertForbidden();
        $this->actingAs($usuario)->put(route('transactions.update', $aberto), $dados)->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->put(route('transactions.update', $pago), $dados)->assertSessionHasNoErrors();

        $this->assertSame('Alterado', $pago->fresh()->description);
        $this->assertSame('Alterado', $aberto->fresh()->description);
    }

    public function test_deleting_soft_deletes_audits_and_hides_from_the_listing(): void
    {
        $lancamento = $this->lancar(['description' => 'Água']);

        $this->actingAs($this->admin)->delete(route('transactions.destroy', $lancamento))
            ->assertSessionHas('sucesso', 'Lançamento excluído com sucesso.');

        $this->assertSoftDeleted($lancamento);
        $this->assertDatabaseHas('audit_logs', ['event' => 'deleted', 'auditable_id' => $lancamento->id]);
        $this->assertSame([], $this->descricoes());
    }

    public function test_user_without_permissions_is_forbidden(): void
    {
        $lancamento = $this->lancar(['description' => 'Água']);
        $semPapel = User::factory()->create();

        $this->actingAs($semPapel)->get(route('transactions.index'))->assertForbidden();
        $this->actingAs($semPapel)->get(route('transactions.export.pdf'))->assertForbidden();
        $this->actingAs($semPapel)->post(route('transactions.store'), [])->assertForbidden();
        $this->actingAs($semPapel)->put(route('transactions.update', $lancamento), [])->assertForbidden();
        $this->actingAs($semPapel)->delete(route('transactions.destroy', $lancamento))->assertForbidden();
        $this->actingAs($semPapel)->post(route('transactions.pay', $lancamento), [])->assertForbidden();
    }
}
