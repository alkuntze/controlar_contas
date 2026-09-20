<?php

namespace Tests\Feature;

use App\Livewire\RecurringBills\Index;
use App\Models\Account;
use App\Models\Category;
use App\Models\RecurringBill;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RecurringBillsGroupByCategoryTest extends TestCase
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
        $response = $this->actingAs($this->admin())->get(route('recurring-bills.index'));

        $response->assertOk();
        $response->assertSee('wire:model.live="groupByCategory"', false);
    }

    public function test_grouping_organizes_recurring_bills_by_category_with_subtotals(): void
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);
        $housing = Category::create(['name' => 'Moradia']);
        $utilities = Category::create(['name' => 'Utilidades']);

        RecurringBill::create([
            'account_id' => $account->id, 'category_id' => $housing->id,
            'description' => 'Aluguel', 'default_amount' => 1700, 'due_day' => 10,
            'start_date' => now()->startOfMonth(), 'active' => true,
        ]);
        RecurringBill::create([
            'account_id' => $account->id, 'category_id' => $housing->id,
            'description' => 'Condomínio', 'default_amount' => 500, 'due_day' => 5,
            'start_date' => now()->startOfMonth(), 'active' => true,
        ]);
        RecurringBill::create([
            'account_id' => $account->id, 'category_id' => $utilities->id,
            'description' => 'Água', 'default_amount' => 80, 'due_day' => 15,
            'start_date' => now()->startOfMonth(), 'active' => true,
        ]);

        $component = Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->set('groupByCategory', true);

        $groups = $component->viewData('groupedRecurringBills');

        $this->assertCount(2, $groups);

        $this->assertSame('Moradia', $groups[0]['category']->name);
        $this->assertCount(2, $groups[0]['bills']);
        $this->assertEqualsWithDelta(2200.0, (float) $groups[0]['total'], 0.001);

        $this->assertSame('Utilidades', $groups[1]['category']->name);
        $this->assertEqualsWithDelta(80.0, (float) $groups[1]['total'], 0.001);
    }

    public function test_grouped_view_shows_no_pagination_and_all_matching_rows(): void
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);
        $category = Category::create(['name' => 'Diversos']);

        for ($i = 1; $i <= 20; $i++) {
            RecurringBill::create([
                'account_id' => $account->id, 'category_id' => $category->id,
                'description' => "Conta {$i}", 'default_amount' => 10, 'due_day' => 10,
                'start_date' => now()->startOfMonth(), 'active' => true,
            ]);
        }

        $component = Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->set('groupByCategory', true);

        $groups = $component->viewData('groupedRecurringBills');

        $this->assertCount(20, $groups[0]['bills']);
    }

    public function test_grouped_totals_are_rendered_in_the_page(): void
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);
        $category = Category::create(['name' => 'Moradia']);

        RecurringBill::create([
            'account_id' => $account->id, 'category_id' => $category->id,
            'description' => 'Aluguel', 'default_amount' => 1700, 'due_day' => 10,
            'start_date' => now()->startOfMonth(), 'active' => true,
        ]);

        $component = Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->set('groupByCategory', true);

        $component->assertSee('Total Moradia');
        $component->assertSee('-1.700,00');
    }
}
