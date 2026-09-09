<?php

namespace Tests\Feature;

use App\Livewire\RecurringBills\Create;
use App\Livewire\RecurringBills\Edit;
use App\Livewire\RecurringBills\Index;
use App\Models\Category;
use App\Models\RecurringBill;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RecurringBillsModalTest extends TestCase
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

    private function bill(): RecurringBill
    {
        $category = Category::create(['name' => 'Água', 'type' => 'expense']);

        return RecurringBill::create([
            'description' => 'Água', 'category_id' => $category->id,
            'due_day' => 10, 'start_date' => now(), 'active' => true,
        ]);
    }

    public function test_direct_urls_to_create_and_edit_still_work(): void
    {
        $admin = $this->admin();
        $bill = $this->bill();

        $this->actingAs($admin)->get(route('recurring-bills.create'))->assertOk();
        $this->actingAs($admin)->get(route('recurring-bills.edit', $bill))->assertOk();
    }

    public function test_creating_a_recurring_bill_through_the_modal_closes_it_and_refreshes_the_list(): void
    {
        $category = Category::create(['name' => 'Luz', 'type' => 'expense']);

        Livewire::actingAs($this->admin())->test(Index::class)->call('openCreate')->assertSet('showCreateModal', true);

        Livewire::actingAs($this->admin())
            ->test(Create::class, ['modal' => true])
            ->set('description', 'Luz')
            ->set('category_id', $category->id)
            ->set('due_day', 5)
            ->set('start_date', now()->format('Y-m-d'))
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('close-recurring-bills-modal')
            ->assertNoRedirect();

        $this->assertDatabaseHas('recurring_bills', ['description' => 'Luz']);
    }

    public function test_editing_a_recurring_bill_through_the_modal_closes_it_without_redirecting(): void
    {
        $bill = $this->bill();

        Livewire::actingAs($this->admin())->test(Index::class)->call('openEdit', $bill->id)->assertSet('editingRecurringBillId', $bill->id);

        Livewire::actingAs($this->admin())
            ->test(Edit::class, ['recurringBill' => $bill, 'modal' => true])
            ->set('description', 'Água Renovada')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('close-recurring-bills-modal')
            ->assertNoRedirect();

        $this->assertDatabaseHas('recurring_bills', ['id' => $bill->id, 'description' => 'Água Renovada']);
    }

    public function test_user_without_permission_cannot_open_create_modal(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)->test(Index::class)->call('openCreate')->assertForbidden();
    }
}
