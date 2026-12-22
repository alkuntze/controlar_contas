<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Category;
use App\Models\Person;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Movimentação de conta (type = transfer): tira de uma conta e coloca em outra. */
class TransactionAccountTransferTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Account $origem;

    private Account $destino;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        $this->admin = User::factory()->create();
        $this->admin->assignRole('Administrador');
        $this->origem = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);
        $this->destino = Account::create(['name' => 'NUBANK-ALK', 'type' => 'checking']);
    }

    private function dados(array $extra = []): array
    {
        return [
            'type' => 'transfer', 'description' => 'Reforço de caixa', 'account_id' => $this->origem->id,
            'destination_account_id' => $this->destino->id, 'amount' => '300,00', 'competency_date' => '2026-12-05',
            ...$extra,
        ];
    }

    public function test_creating_a_transfer_clears_category_person_due_date_and_is_concluded(): void
    {
        $categoria = Category::create(['name' => 'Casa']);
        $pessoa = Person::create(['name' => 'Alessandro']);

        $this->actingAs($this->admin)
            ->post(route('transactions.store'), $this->dados([
                'category_id' => $categoria->id, 'person_id' => $pessoa->id, 'due_date' => '2026-12-10',
                // Dízimo não se aplica a movimentação.
                'wants_tithe' => '1',
            ]))
            ->assertSessionHasNoErrors();

        $transferencia = Transaction::sole();
        $this->assertSame('transfer', $transferencia->type);
        $this->assertSame($this->destino->id, $transferencia->destination_account_id);
        $this->assertSame(300.0, (float) $transferencia->amount);
        $this->assertNull($transferencia->category_id);
        $this->assertNull($transferencia->person_id);
        $this->assertNull($transferencia->due_date);
        $this->assertSame('2026-12-05', $transferencia->paid_at->format('Y-m-d'));
    }

    public function test_destination_is_required_and_must_differ_from_origin(): void
    {
        $this->actingAs($this->admin)
            ->post(route('transactions.store'), $this->dados(['destination_account_id' => $this->origem->id]))
            ->assertSessionHasErrors(['destination_account_id' => 'A conta de destino deve ser diferente da conta de origem.']);

        $this->actingAs($this->admin)
            ->post(route('transactions.store'), $this->dados(['destination_account_id' => '']))
            ->assertSessionHasErrors(['destination_account_id']);

        $this->assertSame(0, Transaction::count());
    }

    public function test_editing_into_a_transfer_and_back_updates_the_destination_account(): void
    {
        $lancamento = Transaction::create([
            'type' => 'expense', 'account_id' => $this->origem->id,
            'description' => 'Reforço de caixa', 'competency_date' => now(), 'amount' => 1000,
        ]);

        $this->actingAs($this->admin)->put(route('transactions.update', $lancamento), $this->dados(['amount' => '1.000,00']))
            ->assertSessionHasNoErrors();

        $lancamento->refresh();
        $this->assertSame('transfer', $lancamento->type);
        $this->assertSame($this->destino->id, $lancamento->destination_account_id);
        $this->assertNotNull($lancamento->paid_at);

        $this->actingAs($this->admin)->put(route('transactions.update', $lancamento), $this->dados(['type' => 'expense']))
            ->assertSessionHasNoErrors();
        $this->assertNull($lancamento->fresh()->destination_account_id);
    }
}
