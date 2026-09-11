<?php

namespace Tests\Feature;

use App\Livewire\Transactions\Index;
use App\Models\Account;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TransactionPayTest extends TestCase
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

    public function test_pay_button_only_shows_for_unpaid_transactions(): void
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);

        $unpaid = Transaction::create([
            'type' => 'expense', 'account_id' => $account->id, 'description' => 'Água',
            'competency_date' => now(), 'amount' => 100,
        ]);

        Transaction::create([
            'type' => 'expense', 'account_id' => $account->id, 'description' => 'Luz',
            'competency_date' => now(), 'amount' => 100, 'paid_at' => now(),
        ]);

        $response = $this->actingAs($this->admin())->get(route('transactions.index'));

        $response->assertOk();
        $response->assertSeeInOrder(['wire:click="openPay('.$unpaid->id.')"'], false);
    }

    public function test_opening_pay_modal_prefills_amount_and_todays_date(): void
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);
        $transaction = Transaction::create([
            'type' => 'expense', 'account_id' => $account->id, 'description' => 'Água',
            'competency_date' => now(), 'amount' => 87.60,
        ]);

        Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('openPay', $transaction->id)
            ->assertSet('payAmount', '87,60')
            ->assertSet('payPaidAt', now()->format('Y-m-d'))
            ->assertSet('payingId', $transaction->id)
            ->assertSet('payAccountId', $account->id);
    }

    public function test_confirming_payment_can_change_the_account(): void
    {
        $original = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);
        $other = Account::create(['name' => 'ALELO', 'type' => 'meal_voucher']);

        $transaction = Transaction::create([
            'type' => 'expense', 'account_id' => $original->id, 'description' => 'Água',
            'competency_date' => now(), 'amount' => 87.60,
        ]);

        Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('openPay', $transaction->id)
            ->set('payAccountId', $other->id)
            ->call('confirmPay')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'account_id' => $other->id,
        ]);
    }

    public function test_confirming_payment_updates_amount_and_paid_at(): void
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);
        $transaction = Transaction::create([
            'type' => 'expense', 'account_id' => $account->id, 'description' => 'Água',
            'competency_date' => now(), 'amount' => 87.60,
        ]);

        Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('openPay', $transaction->id)
            ->set('payAmount', '90,00')
            ->set('payPaidAt', '2026-09-10')
            ->call('confirmPay')
            ->assertHasNoErrors()
            ->assertSet('payingId', null)
            ->assertDispatched('toast', message: 'Pagamento registrado com sucesso.', icon: 'success');

        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'amount' => 90,
            'paid_at' => '2026-09-10 00:00:00',
        ]);
    }

    public function test_pay_button_never_shows_for_income_transactions(): void
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);

        $income = Transaction::create([
            'type' => 'income', 'account_id' => $account->id, 'description' => 'Salário',
            'competency_date' => now(), 'amount' => 1000,
        ]);

        $response = $this->actingAs($this->admin())->get(route('transactions.index'));

        $response->assertOk();
        $response->assertDontSee('wire:click="openPay('.$income->id.')"', false);
    }

    public function test_opening_pay_for_an_income_transaction_is_forbidden(): void
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);
        $income = Transaction::create([
            'type' => 'income', 'account_id' => $account->id, 'description' => 'Salário',
            'competency_date' => now(), 'amount' => 1000,
        ]);

        Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('openPay', $income->id)
            ->assertForbidden();
    }

    public function test_usuario_without_update_permission_cannot_confirm_payment(): void
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);
        $transaction = Transaction::create([
            'type' => 'expense', 'account_id' => $account->id, 'description' => 'Água',
            'competency_date' => now(), 'amount' => 87.60,
        ]);

        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('openPay', $transaction->id)
            ->assertForbidden();
    }
}
