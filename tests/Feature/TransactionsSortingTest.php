<?php

namespace Tests\Feature;

use App\Livewire\Transactions\Index as TransactionsIndex;
use App\Models\Account;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TransactionsSortingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function seedTransactions(Account $account): void
    {
        // Pago, vencido há 10 dias — mesmo pago, não deve aparecer como atrasado.
        Transaction::create([
            'type' => 'expense', 'account_id' => $account->id, 'description' => 'Pago antigo',
            'competency_date' => now(), 'due_date' => now()->subDays(10), 'paid_at' => now()->subDays(9),
            'amount' => 10,
        ]);

        // Atrasado, venceu há 1 dia.
        Transaction::create([
            'type' => 'expense', 'account_id' => $account->id, 'description' => 'Atrasado recente',
            'competency_date' => now(), 'due_date' => now()->subDay(), 'amount' => 20,
        ]);

        // Atrasado, venceu há 5 dias (mais antigo que o anterior).
        Transaction::create([
            'type' => 'expense', 'account_id' => $account->id, 'description' => 'Atrasado antigo',
            'competency_date' => now(), 'due_date' => now()->subDays(5), 'amount' => 30,
        ]);

        // Pendente, vence no futuro.
        Transaction::create([
            'type' => 'expense', 'account_id' => $account->id, 'description' => 'Pendente futuro',
            'competency_date' => now(), 'due_date' => now()->addDays(5), 'amount' => 40,
        ]);
    }

    public function test_default_order_groups_overdue_then_pending_then_paid_by_due_date(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Administrador');
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);
        $this->seedTransactions($account);

        $transactions = Livewire::actingAs($admin)
            ->test(TransactionsIndex::class)
            ->viewData('transactions');

        $this->assertSame(
            ['Atrasado antigo', 'Atrasado recente', 'Pendente futuro', 'Pago antigo'],
            $transactions->pluck('description')->all()
        );
    }

    public function test_clicking_a_column_header_sorts_by_that_column(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Administrador');
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);
        $this->seedTransactions($account);

        $component = Livewire::actingAs($admin)->test(TransactionsIndex::class);

        $ascending = $component->call('sort', 'amount')->viewData('transactions');
        $this->assertSame([10.0, 20.0, 30.0, 40.0], $ascending->pluck('amount')->map(fn ($v) => (float) $v)->all());

        $descending = $component->call('sort', 'amount')->viewData('transactions');
        $this->assertSame([40.0, 30.0, 20.0, 10.0], $descending->pluck('amount')->map(fn ($v) => (float) $v)->all());
    }

    public function test_sortable_headers_are_rendered_with_click_handlers(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Administrador');

        $response = $this->actingAs($admin)->get(route('transactions.index'));

        $response->assertOk();
        $response->assertSee("wire:click=\"sort('due_date')\"", false);
        $response->assertSee("wire:click=\"sort('status')\"", false);
    }
}
