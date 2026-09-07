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

class TransactionSoftDeleteTest extends TestCase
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

    public function test_deleting_a_transaction_soft_deletes_it(): void
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);
        $transaction = Transaction::create([
            'type' => 'expense', 'account_id' => $account->id, 'description' => 'Água',
            'competency_date' => now(), 'amount' => 87.60,
        ]);

        Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('delete', $transaction->id);

        $this->assertSoftDeleted($transaction);
        $this->assertDatabaseHas('transactions', ['id' => $transaction->id]);
    }

    public function test_soft_deleted_transaction_does_not_appear_in_the_listing(): void
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);
        $transaction = Transaction::create([
            'type' => 'expense', 'account_id' => $account->id, 'description' => 'Água',
            'competency_date' => now(), 'amount' => 87.60,
        ]);

        $transaction->delete();

        $component = Livewire::actingAs($this->admin())->test(Index::class);

        $this->assertCount(0, $component->viewData('transactions'));
    }
}
