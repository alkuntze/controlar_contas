<?php

namespace Tests\Feature;

use App\Livewire\Transactions\Create as TransactionsCreate;
use App\Livewire\Transactions\Edit as TransactionsEdit;
use App\Livewire\Transactions\Index as TransactionsIndex;
use App\Models\Account;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TransactionAccountTransferTest extends TestCase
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

    public function test_creating_a_transfer_moves_the_amount_between_accounts(): void
    {
        $origin = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);
        $destination = Account::create(['name' => 'NUBANK-ALK', 'type' => 'checking']);

        Livewire::actingAs($this->admin())
            ->test(TransactionsCreate::class)
            ->set('type', 'transfer')
            ->set('description', 'Reforço de caixa')
            ->set('account_id', $origin->id)
            ->set('destination_account_id', $destination->id)
            ->set('amount', '300,00')
            ->set('competency_date', now()->format('Y-m-d'))
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('transactions', [
            'type' => 'transfer',
            'account_id' => $origin->id,
            'destination_account_id' => $destination->id,
            'amount' => 300,
            'category_id' => null,
            'person_id' => null,
        ]);

        $transfer = Transaction::where('type', 'transfer')->firstOrFail();
        $this->assertNotNull($transfer->paid_at);
    }

    public function test_destination_account_must_differ_from_origin(): void
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);

        Livewire::actingAs($this->admin())
            ->test(TransactionsCreate::class)
            ->set('type', 'transfer')
            ->set('description', 'Reforço de caixa')
            ->set('account_id', $account->id)
            ->set('destination_account_id', $account->id)
            ->set('amount', '300,00')
            ->set('competency_date', now()->format('Y-m-d'))
            ->call('save')
            ->assertHasErrors(['destination_account_id']);

        $this->assertDatabaseMissing('transactions', ['type' => 'transfer']);
    }

    public function test_destination_account_is_required_for_transfers(): void
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);

        Livewire::actingAs($this->admin())
            ->test(TransactionsCreate::class)
            ->set('type', 'transfer')
            ->set('description', 'Reforço de caixa')
            ->set('account_id', $account->id)
            ->set('amount', '300,00')
            ->set('competency_date', now()->format('Y-m-d'))
            ->call('save')
            ->assertHasErrors(['destination_account_id']);
    }

    public function test_transfers_are_excluded_from_entradas_e_saidas_totals(): void
    {
        $origin = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);
        $destination = Account::create(['name' => 'NUBANK-ALK', 'type' => 'checking']);

        Transaction::create([
            'type' => 'income', 'account_id' => $origin->id,
            'description' => 'Salário', 'competency_date' => now(), 'amount' => 5000,
        ]);
        Transaction::create([
            'type' => 'transfer', 'account_id' => $origin->id, 'destination_account_id' => $destination->id,
            'description' => 'Reforço de caixa', 'competency_date' => now(), 'amount' => 1000,
            'paid_at' => now(),
        ]);

        $component = Livewire::actingAs($this->admin())->test(TransactionsIndex::class);

        $this->assertSame(5000.0, $component->viewData('income'));
        $this->assertSame(0.0, $component->viewData('expense'));
    }

    public function test_transfer_shows_transferred_status_and_origin_destination_in_listing(): void
    {
        $origin = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);
        $destination = Account::create(['name' => 'NUBANK-ALK', 'type' => 'checking']);

        Transaction::create([
            'type' => 'transfer', 'account_id' => $origin->id, 'destination_account_id' => $destination->id,
            'description' => 'Reforço de caixa', 'competency_date' => now(), 'amount' => 1000,
            'paid_at' => now(),
        ]);

        $response = $this->actingAs($this->admin())->get(route('transactions.index'));

        $response->assertOk();
        $response->assertSee('Movimentação de conta');
        $response->assertSee('Concluída');
        $response->assertSee('BB-ALK');
        $response->assertSee('NUBANK-ALK');
    }

    public function test_editing_a_transaction_to_transfer_type_updates_destination_account(): void
    {
        $origin = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);
        $destination = Account::create(['name' => 'NUBANK-ALK', 'type' => 'checking']);

        $transaction = Transaction::create([
            'type' => 'expense', 'account_id' => $origin->id,
            'description' => 'Reforço de caixa', 'competency_date' => now(), 'amount' => 1000,
        ]);

        Livewire::actingAs($this->admin())
            ->test(TransactionsEdit::class, ['transaction' => $transaction])
            ->set('type', 'transfer')
            ->set('destination_account_id', $destination->id)
            ->call('save')
            ->assertHasNoErrors();

        $transaction->refresh();

        $this->assertSame('transfer', $transaction->type);
        $this->assertSame($destination->id, $transaction->destination_account_id);
        $this->assertNotNull($transaction->paid_at);
    }
}
