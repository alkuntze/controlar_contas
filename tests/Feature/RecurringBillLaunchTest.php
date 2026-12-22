<?php

namespace Tests\Feature;

use App\Livewire\RecurringBills\Index as RecurringBillsIndex;
use App\Livewire\Transactions\Create as TransactionsCreate;
use App\Livewire\Transactions\Edit as TransactionsEdit;
use App\Models\Account;
use App\Models\Category;
use App\Models\Person;
use App\Models\RecurringBill;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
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

    public function test_recurring_bills_listing_shows_launch_button_when_not_yet_launched(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Administrador');
        $this->makeBill();

        $response = $this->actingAs($admin)->get(route('recurring-bills.index'));

        $response->assertOk();
        $response->assertSee('Lançar este mês');
        $response->assertSee('wire:click="openLaunch(', false);
    }

    public function test_clicking_launch_opens_a_modal_prefilled_from_the_bill(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Administrador');
        $bill = $this->makeBill();

        Livewire::actingAs($admin)
            ->test(RecurringBillsIndex::class)
            ->call('openLaunch', $bill->id)
            ->assertSet('launchingRecurringBillId', $bill->id)
            ->assertSee('Lançar este mês')
            ->assertSee('1.700,00', false);
    }

    public function test_launching_through_the_modal_closes_it_and_marks_the_bill_as_launched(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Administrador');
        $bill = $this->makeBill();

        Livewire::actingAs($admin)
            ->test(RecurringBillsIndex::class)
            ->call('openLaunch', $bill->id)
            ->assertSet('launchingRecurringBillId', $bill->id)
            ->dispatch('close-transactions-modal')
            ->assertSet('launchingRecurringBillId', null);

        $this->assertDatabaseMissing('transactions', ['recurring_bill_id' => $bill->id]);
    }

    public function test_recurring_bills_listing_shows_default_amount_in_red_and_negative(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Administrador');
        $this->makeBill();

        $response = $this->actingAs($admin)->get(route('recurring-bills.index'));

        $response->assertOk();
        $response->assertSee('-1.700,00', false);
        $response->assertSee('text-red-700', false);
    }

    public function test_transaction_create_form_is_prefilled_from_recurring_bill(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Administrador');
        $bill = $this->makeBill();

        Livewire::actingAs($admin)
            ->withQueryParams(['recurring_bill_id' => $bill->id])
            ->test(TransactionsCreate::class)
            ->assertSet('recurring_bill_id', $bill->id)
            ->assertSet('description', 'Aluguel')
            ->assertSet('account_id', $bill->account_id)
            ->assertSet('category_id', $bill->category_id)
            ->assertSet('person_id', $bill->person_id)
            ->assertSet('amount', '1.700,00');
    }

    public function test_launching_a_bill_creates_transaction_linked_to_it(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Administrador');
        $bill = $this->makeBill();

        Livewire::actingAs($admin)
            ->withQueryParams(['recurring_bill_id' => $bill->id])
            ->test(TransactionsCreate::class)
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('transactions.index'));

        $this->assertDatabaseHas('transactions', [
            'recurring_bill_id' => $bill->id,
            'description' => 'Aluguel',
            'amount' => 1700,
        ]);

        $response = $this->actingAs($admin)->get(route('recurring-bills.index'));
        $response->assertSee('Lançado');
        $response->assertDontSee('wire:click="openLaunch('.$bill->id.')"', false);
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

        Livewire::actingAs($admin)
            ->withQueryParams(['recurring_bill_id' => $bill->id])
            ->test(TransactionsCreate::class)
            ->call('save')
            ->assertHasNoErrors();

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

        Livewire::actingAs($admin)
            ->test(TransactionsEdit::class, ['transaction' => $december])
            ->set('competency_date', '2026-11-01')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(2, Transaction::where('recurring_bill_id', $bill->id)
            ->whereDate('competency_date', '2026-11-01')->count());
    }
}
