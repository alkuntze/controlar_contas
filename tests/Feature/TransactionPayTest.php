<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** "Pagar": registra o pagamento de uma saída (valor, conta e data). */
class TransactionPayTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Account $conta;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        $this->admin = User::factory()->create();
        $this->admin->assignRole('Administrador');
        $this->conta = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);
    }

    private function saida(): Transaction
    {
        return Transaction::create([
            'type' => 'expense', 'account_id' => $this->conta->id, 'description' => 'Água',
            'competency_date' => now(), 'amount' => 87.60,
        ]);
    }

    public function test_confirming_payment_updates_amount_paid_at_and_account_and_audits(): void
    {
        $outra = Account::create(['name' => 'ALELO', 'type' => 'meal_voucher']);
        $lancamento = $this->saida();

        $this->actingAs($this->admin)
            ->post(route('transactions.pay', $lancamento), ['amount' => '90,00', 'paid_at' => '2026-09-10', 'account_id' => $outra->id])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('sucesso', 'Pagamento registrado com sucesso.');

        $this->assertDatabaseHas('transactions', [
            'id' => $lancamento->id, 'amount' => 90, 'paid_at' => '2026-09-10 00:00:00', 'account_id' => $outra->id,
        ]);
        $this->assertDatabaseHas('audit_logs', ['event' => 'updated', 'description' => 'Pagamento registrado para "Água".']);
    }

    public function test_payment_requires_amount_date_and_account(): void
    {
        $this->actingAs($this->admin)
            ->post(route('transactions.pay', $this->saida()), ['amount' => '90', 'paid_at' => '', 'account_id' => ''])
            ->assertSessionHasErrors(['amount', 'paid_at', 'account_id']);
    }

    public function test_paying_an_income_is_forbidden(): void
    {
        $entrada = Transaction::create([
            'type' => 'income', 'account_id' => $this->conta->id, 'description' => 'Salário',
            'competency_date' => now(), 'amount' => 1000,
        ]);

        $this->actingAs($this->admin)
            ->post(route('transactions.pay', $entrada), ['amount' => '1.000,00', 'paid_at' => '2026-09-10', 'account_id' => $this->conta->id])
            ->assertForbidden();

        $this->assertNull($entrada->fresh()->paid_at);
    }

    public function test_user_without_update_permission_cannot_pay(): void
    {
        $lancamento = $this->saida();

        $this->actingAs(User::factory()->create())
            ->post(route('transactions.pay', $lancamento), ['amount' => '90,00', 'paid_at' => '2026-09-10', 'account_id' => $this->conta->id])
            ->assertForbidden();
    }
}
