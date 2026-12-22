<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Category;
use App\Models\Person;
use App\Models\RecurringBill;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RecurringBillLaunchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function makeBill(): RecurringBill
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);
        $category = Category::create(['name' => 'Aluguel']);
        $person = Person::create(['name' => 'Alessandro']);

        return RecurringBill::create([
            'category_id' => $category->id,
            'account_id' => $account->id,
            'person_id' => $person->id,
            'description' => 'Aluguel',
            'default_amount' => 1700,
            'due_day' => 15,
            'start_date' => now()->subYear(),
            'active' => true,
        ]);
    }

    public function test_transaction_create_form_is_prefilled_from_recurring_bill(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Administrador');
        $bill = $this->makeBill();

        $this->travelTo('2026-12-03 10:00:00');

        // ?recorrente=ID (botão "Lançar" do Painel) abre o Novo lançamento já preenchido.
        $this->actingAs($admin)->get(route('transactions.index', ['recorrente' => $bill->id]))
            ->assertInertia(fn (Assert $page) => $page->where('recorrente', [
                'recurring_bill_id' => $bill->id,
                'description' => 'Aluguel',
                'person_id' => $bill->person_id,
                'account_id' => $bill->account_id,
                'category_id' => $bill->category_id,
                'competency_date' => '2026-12-01',
                'due_date' => '2026-12-15',
                'amount' => 1700,
            ]));

        $this->actingAs($admin)->get(route('transactions.index', ['recorrente' => 999]))
            ->assertInertia(fn (Assert $page) => $page->where('recorrente', null));
    }

    public function test_launching_a_bill_creates_transaction_linked_to_it(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Administrador');
        $bill = $this->makeBill();

        $this->actingAs($admin)->post(route('transactions.store'), [
            'type' => 'expense', 'recurring_bill_id' => $bill->id, 'description' => 'Aluguel',
            'account_id' => $bill->account_id, 'category_id' => $bill->category_id, 'person_id' => $bill->person_id,
            'amount' => '1.700,00', 'competency_date' => now()->startOfMonth()->format('Y-m-d'),
        ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('transactions', [
            'recurring_bill_id' => $bill->id,
            'description' => 'Aluguel',
            'amount' => 1700,
        ]);

        $this->actingAs($admin)->get(route('recurring-bills.index'))
            ->assertInertia(fn (Assert $page) => $page->where('contas.data.0.lancada', true));
    }

    public function test_same_bill_can_have_more_than_one_transaction_in_the_same_competency(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Administrador');
        $bill = $this->makeBill();

        Transaction::create([
            'type' => 'expense',
            'account_id' => $bill->account_id,
            'category_id' => $bill->category_id,
            'recurring_bill_id' => $bill->id,
            'description' => 'Aluguel',
            'competency_date' => now()->startOfMonth(),
            'amount' => 1700,
        ]);

        $this->actingAs($admin)->post(route('transactions.store'), [
            'type' => 'expense', 'recurring_bill_id' => $bill->id, 'description' => 'Aluguel',
            'account_id' => $bill->account_id, 'category_id' => $bill->category_id, 'person_id' => $bill->person_id,
            'amount' => '1.700,00', 'competency_date' => now()->startOfMonth()->format('Y-m-d'),
        ])
            ->assertSessionHasNoErrors();

        $this->assertSame(2, Transaction::where('recurring_bill_id', $bill->id)->count());
    }

    public function test_editing_a_bill_transaction_into_a_competency_that_already_has_one_is_allowed(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Administrador');
        $bill = $this->makeBill();

        $base = [
            'type' => 'expense',
            'account_id' => $bill->account_id,
            'category_id' => $bill->category_id,
            'recurring_bill_id' => $bill->id,
            'description' => 'Aluguel',
            'amount' => 1700,
        ];
        Transaction::create([...$base, 'competency_date' => '2026-11-01']);
        $december = Transaction::create([...$base, 'competency_date' => '2026-12-01']);

        $this->actingAs($admin)->put(route('transactions.update', $december), [
            'type' => 'expense', 'description' => 'Aluguel', 'account_id' => $bill->account_id,
            'category_id' => $bill->category_id, 'amount' => '1.700,00', 'competency_date' => '2026-11-01',
        ])->assertSessionHasNoErrors();

        $this->assertSame($bill->id, $december->fresh()->recurring_bill_id);

        $this->assertSame(2, Transaction::where('recurring_bill_id', $bill->id)
            ->whereDate('competency_date', '2026-11-01')->count());
    }
}
