<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Person;
use App\Models\RecurringBill;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Tela Contas Recorrentes no SPA (Inertia): listagem (paginada ou agrupada por categoria),
 * criar/editar/excluir e "Lançar este mês".
 */
class RecurringBillsTest extends TestCase
{
    use RefreshDatabase;

    private Account $conta;

    private Category $casa;

    private Category $carro;

    private Person $pessoa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        $this->travelTo(now()->setDate(2026, 12, 10));

        $this->conta = Account::create(['name' => 'SANTANDER', 'type' => 'checking']);
        $this->casa = Category::create(['name' => 'Casa']);
        $this->carro = Category::create(['name' => 'Carro']);
        $this->pessoa = Person::create(['name' => 'Graciela']);
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->assignRole('Administrador');

        return $admin;
    }

    private function conta(array $dados = []): RecurringBill
    {
        return RecurringBill::create([
            'description' => 'Água',
            'category_id' => $this->casa->id,
            'account_id' => $this->conta->id,
            'person_id' => $this->pessoa->id,
            'default_amount' => 47.57,
            'due_day' => 21,
            'start_date' => '2026-01-01',
            'active' => true,
            ...$dados,
        ]);
    }

    /** @return list<string> */
    private function descricoes(array $query = []): array
    {
        $nomes = [];

        $this->actingAs($this->admin())->get(route('recurring-bills.index', $query))->assertOk()
            ->assertInertia(function (Assert $page) use (&$nomes) {
                $page->component('recurring-bills/index');
                $nomes = array_column($page->toArray()['props']['contas']['data'], 'description');
            });

        return $nomes;
    }

    public function test_listing_brings_names_amount_and_this_month_due_date(): void
    {
        $this->conta(['due_day' => 31]);

        $this->actingAs($this->admin())->get(route('recurring-bills.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('recurring-bills/index')
                ->where('grupos', null)
                ->where('mes', 'dezembro de 2026')
                ->where('competencia', '2026-12-01')
                ->has('opcoes.categorias', 2)
                ->has('contas.data.0', fn (Assert $c) => $c
                    ->where('description', 'Água')
                    ->where('category_name', 'Casa')
                    ->where('account_name', 'SANTANDER')
                    ->where('person_name', 'Graciela')
                    ->where('default_amount', 47.57)
                    ->where('lancada', false)
                    ->where('vencimento_mes', '2026-12-31')
                    ->etc()));
    }

    public function test_listing_sorts_and_filters(): void
    {
        $this->conta(['description' => 'Aluguel', 'due_day' => 21]);
        $this->conta(['description' => 'IPVA', 'category_id' => $this->carro->id, 'person_id' => null, 'due_day' => 5, 'active' => false]);

        $this->assertSame(['Aluguel', 'IPVA'], $this->descricoes());
        $this->assertSame(['IPVA', 'Aluguel'], $this->descricoes(['ordem' => 'due_day']));
        $this->assertSame(['IPVA'], $this->descricoes(['categoria' => (string) $this->carro->id]));
        $this->assertSame(['Aluguel'], $this->descricoes(['pessoa' => (string) $this->pessoa->id]));
        $this->assertSame(['Aluguel'], $this->descricoes(['ativo' => '1']));
        $this->assertSame(['IPVA'], $this->descricoes(['busca' => 'IPV']));
    }

    public function test_grouping_by_category_lists_all_with_subtotals(): void
    {
        $this->conta(['description' => 'Água', 'default_amount' => 47.57]);
        $this->conta(['description' => 'Luz', 'default_amount' => 100]);
        $this->conta(['description' => 'IPVA', 'category_id' => $this->carro->id, 'default_amount' => 900]);

        $this->actingAs($this->admin())->get(route('recurring-bills.index', ['agrupar' => '1']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('contas', null)
                ->has('grupos', 2)
                ->where('grupos.0.categoria', 'Carro')
                ->where('grupos.0.total', 900)
                ->where('grupos.1.categoria', 'Casa')
                ->where('grupos.1.total', 147.57)
                ->has('grupos.1.itens', 2));
    }

    public function test_bill_with_a_transaction_this_month_is_marked_as_launched(): void
    {
        $bill = $this->conta();
        Transaction::create(['type' => 'expense', 'account_id' => $this->conta->id, 'recurring_bill_id' => $bill->id, 'description' => 'Água', 'competency_date' => '2026-11-01', 'amount' => 10]);

        $this->actingAs($this->admin())->get(route('recurring-bills.index'))
            ->assertInertia(fn (Assert $page) => $page->where('contas.data.0.lancada', false));

        Transaction::create(['type' => 'expense', 'account_id' => $this->conta->id, 'recurring_bill_id' => $bill->id, 'description' => 'Água', 'competency_date' => '2026-12-01', 'amount' => 10]);

        $this->actingAs($this->admin())->get(route('recurring-bills.index'))
            ->assertInertia(fn (Assert $page) => $page->where('contas.data.0.lancada', true));
    }

    public function test_creating_converts_the_money_mask_and_is_audited(): void
    {
        $this->actingAs($this->admin())
            ->from(route('recurring-bills.index'))
            ->post(route('recurring-bills.store'), [
                'description' => 'Aluguel',
                'category_id' => $this->casa->id,
                'account_id' => '',
                'person_id' => '',
                'default_amount' => '1.700,00',
                'due_day' => 15,
                'start_date' => '2026-12-01',
                'active' => '1',
            ])
            ->assertRedirect(route('recurring-bills.index'))
            ->assertSessionHas('sucesso', 'Conta recorrente criada com sucesso.');

        $bill = RecurringBill::where('description', 'Aluguel')->firstOrFail();
        $this->assertSame('1700.00', $bill->default_amount);
        $this->assertNull($bill->account_id);
        $this->assertDatabaseHas('audit_logs', ['event' => 'created', 'auditable_id' => $bill->id, 'auditable_type' => RecurringBill::class]);
    }

    public function test_validation_messages(): void
    {
        $this->actingAs($this->admin())
            ->post(route('recurring-bills.store'), [
                'description' => 'Aluguel',
                'category_id' => '',
                'default_amount' => '1700',
                'due_day' => 32,
                'start_date' => '2026-12-01',
                'end_date' => '2026-11-01',
            ])
            ->assertSessionHasErrors([
                'category_id' => 'O campo categoria é obrigatório.',
                'default_amount' => 'Informe o valor no formato 1.234,56.',
                'due_day',
                'end_date',
            ]);
    }

    public function test_updating_is_audited(): void
    {
        $bill = $this->conta();

        $this->actingAs($this->admin())
            ->from(route('recurring-bills.index'))
            ->put(route('recurring-bills.update', $bill), [
                'description' => 'Água SAMAE',
                'category_id' => $this->casa->id,
                'default_amount' => '50,00',
                'due_day' => 20,
                'start_date' => '2026-01-01',
                'active' => '0',
            ])
            ->assertSessionHas('sucesso', 'Conta recorrente atualizada com sucesso.');

        $bill->refresh();
        $this->assertSame(['Água SAMAE', '50.00', 20, false], [$bill->description, $bill->default_amount, $bill->due_day, $bill->active]);
        $this->assertSame('Água', AuditLog::where('event', 'updated')->where('auditable_id', $bill->id)->firstOrFail()->changes['description']['old']);
    }

    public function test_deleting_soft_deletes_and_is_audited(): void
    {
        $bill = $this->conta();

        $this->actingAs($this->admin())
            ->from(route('recurring-bills.index'))
            ->delete(route('recurring-bills.destroy', $bill))
            ->assertSessionHas('sucesso', 'Conta recorrente excluída com sucesso.');

        $this->assertSoftDeleted($bill);
        $this->assertDatabaseHas('audit_logs', ['event' => 'deleted', 'auditable_id' => $bill->id, 'auditable_type' => RecurringBill::class]);
    }

    public function test_launching_this_month_creates_an_expense_linked_to_the_bill(): void
    {
        $bill = $this->conta();

        $this->actingAs($this->admin())
            ->from(route('recurring-bills.index'))
            ->post(route('recurring-bills.launch', $bill), [
                'description' => 'Água',
                'person_id' => $this->pessoa->id,
                'account_id' => $this->conta->id,
                'category_id' => $this->casa->id,
                'competency_date' => '2026-12-01',
                'due_date' => '2026-12-21',
                'paid_at' => '',
                'amount' => '47,57',
                'notes' => '',
            ])
            ->assertRedirect(route('recurring-bills.index'))
            ->assertSessionHas('sucesso', 'Lançamento criado com sucesso.');

        $transaction = Transaction::where('recurring_bill_id', $bill->id)->firstOrFail();
        $this->assertSame('expense', $transaction->type);
        $this->assertEquals(47.57, $transaction->amount);
        $this->assertSame('2026-12-21', $transaction->due_date->toDateString());
        $this->assertNull($transaction->paid_at);
        $this->assertDatabaseHas('audit_logs', ['event' => 'created', 'auditable_id' => $transaction->id, 'auditable_type' => Transaction::class]);
    }

    public function test_launching_requires_account_amount_and_competency(): void
    {
        $bill = $this->conta();

        $this->actingAs($this->admin())
            ->post(route('recurring-bills.launch', $bill), ['description' => 'Água', 'account_id' => '', 'amount' => '', 'competency_date' => ''])
            ->assertSessionHasErrors([
                'account_id' => 'O campo conta é obrigatório.',
                'amount' => 'O campo valor é obrigatório.',
                'competency_date' => 'O campo competência é obrigatório.',
            ]);

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_permissions_are_checked_per_action(): void
    {
        $bill = $this->conta();

        // Quem pode ver contas recorrentes mas não lançar.
        $papel = Role::findOrCreate('Só contas recorrentes');
        $papel->syncPermissions(['view_any_recurring_bills']);
        $usuario = User::factory()->create();
        $usuario->assignRole($papel);

        $this->actingAs($usuario)->get(route('recurring-bills.index'))->assertOk();
        $this->actingAs($usuario)->post(route('recurring-bills.launch', $bill), [])->assertForbidden();
        $this->actingAs($usuario)->post(route('recurring-bills.store'), [])->assertForbidden();
        $this->actingAs($usuario)->put(route('recurring-bills.update', $bill), [])->assertForbidden();
        $this->actingAs($usuario)->delete(route('recurring-bills.destroy', $bill))->assertForbidden();

        $this->assertNotSoftDeleted($bill);
        $this->assertDatabaseCount('transactions', 0);
    }
}
