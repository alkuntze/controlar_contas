<?php

namespace Tests\Feature;

use App\Livewire\Transactions\Create;
use App\Livewire\Transactions\Edit;
use App\Livewire\Transactions\Index;
use App\Models\Account;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TransactionsModalTest extends TestCase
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

    public function test_direct_urls_to_create_and_edit_still_work(): void
    {
        $admin = $this->admin();
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);
        $transaction = Transaction::create([
            'type' => 'expense', 'account_id' => $account->id, 'description' => 'Água',
            'competency_date' => now(), 'amount' => 87.60,
        ]);

        $this->actingAs($admin)->get(route('transactions.create'))->assertOk();
        $this->actingAs($admin)->get(route('transactions.edit', $transaction))->assertOk();
    }

    public function test_creating_a_transaction_through_the_modal_closes_it_and_refreshes_the_list(): void
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);

        Livewire::actingAs($this->admin())->test(Index::class)->call('openCreate')->assertSet('showCreateModal', true);

        Livewire::actingAs($this->admin())
            ->test(Create::class, ['modal' => true])
            ->set('description', 'Água')
            ->set('account_id', $account->id)
            ->set('amount', '100,00')
            ->set('competency_date', now()->format('Y-m-d'))
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('close-transactions-modal')
            ->assertNoRedirect();

        $this->assertDatabaseHas('transactions', ['description' => 'Água']);
    }

    public function test_editing_a_transaction_through_the_modal_closes_it_without_redirecting(): void
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);
        $transaction = Transaction::create([
            'type' => 'expense', 'account_id' => $account->id, 'description' => 'Água',
            'competency_date' => now(), 'amount' => 87.60,
        ]);

        Livewire::actingAs($this->admin())->test(Index::class)->call('openEdit', $transaction->id)->assertSet('editingTransactionId', $transaction->id);

        Livewire::actingAs($this->admin())
            ->test(Edit::class, ['transaction' => $transaction, 'modal' => true])
            ->set('description', 'Água Renegociada')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('close-transactions-modal')
            ->assertNoRedirect();

        $this->assertDatabaseHas('transactions', ['id' => $transaction->id, 'description' => 'Água Renegociada']);
    }

    public function test_usuario_cannot_open_edit_modal_for_a_paid_transaction(): void
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);
        $transaction = Transaction::create([
            'type' => 'expense', 'account_id' => $account->id, 'description' => 'Água',
            'competency_date' => now(), 'amount' => 87.60, 'paid_at' => now(),
        ]);

        $user = User::factory()->create();
        $user->assignRole('Usuário');

        Livewire::actingAs($user)->test(Index::class)->call('openEdit', $transaction->id)->assertForbidden();
    }

    public function test_user_without_permission_cannot_open_create_modal(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)->test(Index::class)->call('openCreate')->assertForbidden();
    }
}
