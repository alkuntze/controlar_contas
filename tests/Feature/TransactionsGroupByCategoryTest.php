<?php

namespace Tests\Feature;

use App\Livewire\Transactions\Index;
use App\Models\Account;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TransactionsGroupByCategoryTest extends TestCase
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

    public function test_toggle_is_rendered_and_reactive(): void
    {
        $response = $this->actingAs($this->admin())->get(route('transactions.index'));

        $response->assertOk();
        $response->assertSee('wire:model.live="groupByCategory"', false);
    }

    public function test_grouping_organizes_transactions_by_category_with_subtotals(): void
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);
        $food = Category::create(['name' => 'Alimentação', 'type' => 'expense']);
        $utilities = Category::create(['name' => 'Utilidades', 'type' => 'expense']);

        Transaction::create([
            'type' => 'expense', 'account_id' => $account->id, 'category_id' => $food->id,
            'description' => 'Mercado', 'competency_date' => now(), 'amount' => 100,
        ]);
        Transaction::create([
            'type' => 'expense', 'account_id' => $account->id, 'category_id' => $food->id,
            'description' => 'Padaria', 'competency_date' => now(), 'amount' => 50,
        ]);
        Transaction::create([
            'type' => 'expense', 'account_id' => $account->id, 'category_id' => $utilities->id,
            'description' => 'Água', 'competency_date' => now(), 'amount' => 80,
        ]);
        Transaction::create([
            'type' => 'expense', 'account_id' => $account->id, 'category_id' => null,
            'description' => 'Diversos', 'competency_date' => now(), 'amount' => 10,
        ]);

        $component = Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->set('groupByCategory', true);

        $groups = $component->viewData('groupedTransactions');

        $this->assertCount(3, $groups);

        $this->assertSame('Alimentação', $groups[0]['category']->name);
        $this->assertCount(2, $groups[0]['transactions']);
        $this->assertEqualsWithDelta(-150.0, (float) $groups[0]['total'], 0.001);

        $this->assertSame('Utilidades', $groups[1]['category']->name);
        $this->assertEqualsWithDelta(-80.0, (float) $groups[1]['total'], 0.001);

        $this->assertNull($groups[2]['category']);
    }

    public function test_grouped_view_shows_no_pagination_and_all_matching_rows(): void
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);
        $category = Category::create(['name' => 'Diversos', 'type' => 'expense']);

        for ($i = 1; $i <= 25; $i++) {
            Transaction::create([
                'type' => 'expense', 'account_id' => $account->id, 'category_id' => $category->id,
                'description' => "Item {$i}", 'competency_date' => now(), 'amount' => 10,
            ]);
        }

        $component = Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->set('groupByCategory', true);

        $groups = $component->viewData('groupedTransactions');

        $this->assertCount(25, $groups[0]['transactions']);
    }

    public function test_grouped_totals_are_rendered_in_the_page(): void
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);
        $category = Category::create(['name' => 'Alimentação', 'type' => 'expense']);

        Transaction::create([
            'type' => 'expense', 'account_id' => $account->id, 'category_id' => $category->id,
            'description' => 'Mercado', 'competency_date' => now(), 'amount' => 100,
        ]);

        $component = Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->set('groupByCategory', true);

        $component->assertSee('Total Alimentação');
        $component->assertSee('-100,00');
    }
}
