<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionEditRestrictionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function paidTransaction(): Transaction
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);

        return Transaction::create([
            'type' => 'expense', 'account_id' => $account->id, 'description' => 'Água',
            'competency_date' => now(), 'amount' => 87.60, 'paid_at' => now(),
        ]);
    }

    public function test_usuario_cannot_open_edit_page_for_a_paid_transaction(): void
    {
        $transaction = $this->paidTransaction();
        $user = User::factory()->create();
        $user->assignRole('Usuário');

        $this->actingAs($user)->get(route('transactions.edit', $transaction))->assertForbidden();
    }

    public function test_administrador_can_open_edit_page_for_a_paid_transaction(): void
    {
        $transaction = $this->paidTransaction();
        $admin = User::factory()->create();
        $admin->assignRole('Administrador');

        $this->actingAs($admin)->get(route('transactions.edit', $transaction))->assertOk();
    }

    public function test_usuario_can_still_edit_an_unpaid_transaction(): void
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);
        $transaction = Transaction::create([
            'type' => 'expense', 'account_id' => $account->id, 'description' => 'Água',
            'competency_date' => now(), 'amount' => 87.60,
        ]);

        $user = User::factory()->create();
        $user->assignRole('Usuário');

        $this->actingAs($user)->get(route('transactions.edit', $transaction))->assertOk();
    }

    public function test_edit_link_is_hidden_for_usuario_on_paid_transactions_but_shown_for_administrador(): void
    {
        $transaction = $this->paidTransaction();

        $user = User::factory()->create();
        $user->assignRole('Usuário');
        $this->actingAs($user)->get(route('transactions.index'))
            ->assertDontSee('href="'.route('transactions.edit', $transaction).'"', false);

        $admin = User::factory()->create();
        $admin->assignRole('Administrador');
        $this->actingAs($admin)->get(route('transactions.index'))
            ->assertSee('href="'.route('transactions.edit', $transaction).'"', false);
    }
}
