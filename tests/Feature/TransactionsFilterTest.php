<?php

namespace Tests\Feature;

use App\Livewire\Transactions\Index as TransactionsIndex;
use App\Models\Account;
use App\Models\Category;
use App\Models\Person;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TransactionsFilterTest extends TestCase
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

    public function test_filter_inputs_update_the_listing_without_a_search_button(): void
    {
        $response = $this->actingAs($this->admin())->get(route('transactions.index'));

        $response->assertOk();
        // wire:model.live (não wire:model puro) é o que dispara a atualização
        // assim que o usuário troca o valor, sem precisar de botão "Pesquisar".
        $response->assertSee('wire:model.live="filterCompetency"', false);
        $response->assertSee('wire:model.live="filterType"', false);
        $response->assertSee('wire:model.live="filterStatus"', false);
        $response->assertSee('wire:model.live="filterPerson"', false);
        $response->assertSee('wire:model.live="filterAccount"', false);
        $response->assertSee('wire:model.live="filterCategory"', false);
        $response->assertSee('wire:model.live="filterDueFrom"', false);
        $response->assertSee('wire:model.live="filterDueTo"', false);
        $response->assertDontSee('Pesquisar');
    }

    public function test_defaults_to_the_current_competency_month(): void
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);

        Transaction::create([
            'type' => 'expense', 'account_id' => $account->id, 'description' => 'Deste mês',
            'competency_date' => now(), 'amount' => 10,
        ]);
        Transaction::create([
            'type' => 'expense', 'account_id' => $account->id, 'description' => 'Mês passado',
            'competency_date' => now()->subMonth(), 'amount' => 20,
        ]);

        $transactions = Livewire::actingAs($this->admin())
            ->test(TransactionsIndex::class)
            ->viewData('transactions');

        $this->assertSame(['Deste mês'], $transactions->pluck('description')->all());
    }

    public function test_filters_by_type_status_person_account_and_category(): void
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);
        $otherAccount = Account::create(['name' => 'NUBANK', 'type' => 'checking']);
        $category = Category::create(['name' => 'Aluguel']);
        $person = Person::create(['name' => 'Alessandro']);

        $target = Transaction::create([
            'type' => 'expense', 'account_id' => $account->id, 'category_id' => $category->id,
            'person_id' => $person->id, 'description' => 'Aluguel', 'competency_date' => now(),
            'due_date' => now()->subDay(), 'amount' => 1700,
        ]);

        Transaction::create([
            'type' => 'income', 'account_id' => $otherAccount->id, 'description' => 'Salário',
            'competency_date' => now(), 'amount' => 5000,
        ]);

        $component = Livewire::actingAs($this->admin())->test(TransactionsIndex::class);

        $component->set('filterType', 'expense');
        $this->assertSame([$target->id], $component->viewData('transactions')->pluck('id')->all());

        $component->set('filterType', '')->set('filterStatus', 'overdue');
        $this->assertSame([$target->id], $component->viewData('transactions')->pluck('id')->all());

        $component->set('filterStatus', '')->set('filterPerson', $person->id);
        $this->assertSame([$target->id], $component->viewData('transactions')->pluck('id')->all());

        $component->set('filterPerson', null)->set('filterAccount', $account->id);
        $this->assertSame([$target->id], $component->viewData('transactions')->pluck('id')->all());

        $component->set('filterAccount', null)->set('filterCategory', $category->id);
        $this->assertSame([$target->id], $component->viewData('transactions')->pluck('id')->all());
    }

    public function test_filters_by_paid_and_received_status_separately(): void
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);

        $paidExpense = Transaction::create([
            'type' => 'expense', 'account_id' => $account->id, 'description' => 'Aluguel',
            'competency_date' => now(), 'amount' => 1700, 'paid_at' => now(),
        ]);

        $receivedIncome = Transaction::create([
            'type' => 'income', 'account_id' => $account->id, 'description' => 'Salário',
            'competency_date' => now(), 'amount' => 5000, 'paid_at' => now(),
        ]);

        $component = Livewire::actingAs($this->admin())->test(TransactionsIndex::class);

        $component->set('filterStatus', 'paid');
        $this->assertSame([$paidExpense->id], $component->viewData('transactions')->pluck('id')->all());

        $component->set('filterStatus', 'received');
        $this->assertSame([$receivedIncome->id], $component->viewData('transactions')->pluck('id')->all());
    }

    public function test_filters_by_due_date_range(): void
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);

        $target = Transaction::create([
            'type' => 'expense', 'account_id' => $account->id, 'description' => 'Aluguel',
            'competency_date' => now(), 'due_date' => now()->startOfMonth()->addDays(14), 'amount' => 1700,
        ]);

        Transaction::create([
            'type' => 'expense', 'account_id' => $account->id, 'description' => 'Água',
            'competency_date' => now(), 'due_date' => now()->startOfMonth()->addDays(2), 'amount' => 90,
        ]);

        $component = Livewire::actingAs($this->admin())
            ->test(TransactionsIndex::class)
            ->set('filterDueFrom', now()->startOfMonth()->addDays(10)->format('Y-m-d'))
            ->set('filterDueTo', now()->startOfMonth()->addDays(20)->format('Y-m-d'));

        $this->assertSame([$target->id], $component->viewData('transactions')->pluck('id')->all());
    }

    public function test_clear_filters_resets_to_defaults_and_shows_all_months(): void
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);

        Transaction::create([
            'type' => 'expense', 'account_id' => $account->id, 'description' => 'Deste mês',
            'competency_date' => now(), 'amount' => 10,
        ]);
        Transaction::create([
            'type' => 'expense', 'account_id' => $account->id, 'description' => 'Mês passado',
            'competency_date' => now()->subMonth(), 'amount' => 20,
        ]);

        $component = Livewire::actingAs($this->admin())
            ->test(TransactionsIndex::class)
            ->set('filterType', 'expense')
            ->call('clearFilters');

        $component->assertSet('filterCompetency', '')->assertSet('filterType', '');

        $this->assertCount(2, $component->viewData('transactions'));
    }
}
