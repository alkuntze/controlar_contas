<?php

namespace Tests\Feature;

use App\Livewire\Transactions\Create;
use App\Models\Account;
use App\Models\Category;
use App\Models\Person;
use App\Models\TitheSetting;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TransactionTitheOfferingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);

        Category::create(['name' => 'Dízimo', 'type' => 'expense']);
        Category::create(['name' => 'Oferta', 'type' => 'expense']);

        TitheSetting::create([
            'person_id' => null,
            'tithe_percent' => 10,
            'offering_percent' => 2,
            'active' => true,
            'effective_from' => '2026-01-01',
        ]);
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->assignRole('Administrador');

        return $admin;
    }

    public function test_tithe_checkbox_only_appears_for_income(): void
    {
        $component = Livewire::actingAs($this->admin())->test(Create::class);

        $component->assertDontSee('Dizimar');

        $component->set('type', 'income');
        $component->assertSee('Dizimar');
    }

    public function test_creating_income_with_tithe_creates_a_linked_expense_at_ten_percent(): void
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);
        $person = Person::create(['name' => 'Alessandro', 'active' => true]);

        Livewire::actingAs($this->admin())
            ->test(Create::class)
            ->set('type', 'income')
            ->set('description', 'Salário')
            ->set('person_id', $person->id)
            ->set('account_id', $account->id)
            ->set('amount', '1.000,00')
            ->set('wantsTithe', true)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('transactions', [
            'description' => 'Salário',
            'type' => 'income',
            'amount' => 1000,
        ]);

        $this->assertDatabaseHas('transactions', [
            'type' => 'expense',
            'category_id' => Category::where('name', 'Dízimo')->value('id'),
            'amount' => 100,
            'account_id' => $account->id,
            'person_id' => $person->id,
        ]);
    }

    public function test_offering_by_percent_uses_default_setting_when_not_overridden(): void
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);

        Livewire::actingAs($this->admin())
            ->test(Create::class)
            ->set('type', 'income')
            ->set('description', 'Salário')
            ->set('account_id', $account->id)
            ->set('amount', '1.000,00')
            ->set('wantsOffering', true)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('transactions', [
            'type' => 'expense',
            'category_id' => Category::where('name', 'Oferta')->value('id'),
            'amount' => 20,
        ]);
    }

    public function test_offering_by_custom_percent_overrides_default(): void
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);

        Livewire::actingAs($this->admin())
            ->test(Create::class)
            ->set('type', 'income')
            ->set('description', 'Salário')
            ->set('account_id', $account->id)
            ->set('amount', '1.000,00')
            ->set('wantsOffering', true)
            ->set('offeringMode', 'percent')
            ->set('offeringPercent', '5')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('transactions', [
            'type' => 'expense',
            'category_id' => Category::where('name', 'Oferta')->value('id'),
            'amount' => 50,
        ]);
    }

    public function test_offering_by_fixed_value(): void
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);

        Livewire::actingAs($this->admin())
            ->test(Create::class)
            ->set('type', 'income')
            ->set('description', 'Salário')
            ->set('account_id', $account->id)
            ->set('amount', '1.000,00')
            ->set('wantsOffering', true)
            ->set('offeringMode', 'value')
            ->set('offeringValue', '75,00')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('transactions', [
            'type' => 'expense',
            'category_id' => Category::where('name', 'Oferta')->value('id'),
            'amount' => 75,
        ]);
    }

    public function test_offering_fixed_value_cannot_exceed_the_entry_amount(): void
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);

        Livewire::actingAs($this->admin())
            ->test(Create::class)
            ->set('type', 'income')
            ->set('description', 'Salário')
            ->set('account_id', $account->id)
            ->set('amount', '1.000,00')
            ->set('wantsOffering', true)
            ->set('offeringMode', 'value')
            ->set('offeringValue', '1.000,01')
            ->call('save')
            ->assertHasErrors(['offeringValue']);

        $this->assertDatabaseMissing('transactions', [
            'category_id' => Category::where('name', 'Oferta')->value('id'),
        ]);
    }

    public function test_offering_fixed_value_shows_error_immediately_without_saving(): void
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);

        Livewire::actingAs($this->admin())
            ->test(Create::class)
            ->set('type', 'income')
            ->set('account_id', $account->id)
            ->set('amount', '1.000,00')
            ->set('wantsOffering', true)
            ->set('offeringMode', 'value')
            ->set('offeringValue', '1.000,01')
            ->assertHasErrors(['offeringValue']);
    }

    public function test_offering_fixed_value_equal_to_the_entry_amount_is_allowed(): void
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);

        Livewire::actingAs($this->admin())
            ->test(Create::class)
            ->set('type', 'income')
            ->set('description', 'Salário')
            ->set('account_id', $account->id)
            ->set('amount', '1.000,00')
            ->set('wantsOffering', true)
            ->set('offeringMode', 'value')
            ->set('offeringValue', '1.000,00')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('transactions', [
            'type' => 'expense',
            'category_id' => Category::where('name', 'Oferta')->value('id'),
            'amount' => 1000,
        ]);
    }

    public function test_tithe_setting_specific_to_person_overrides_global_default(): void
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);
        $person = Person::create(['name' => 'Alessandro', 'active' => true]);

        TitheSetting::create([
            'person_id' => $person->id,
            'tithe_percent' => 15,
            'offering_percent' => 2,
            'active' => true,
            'effective_from' => '2026-01-01',
        ]);

        Livewire::actingAs($this->admin())
            ->test(Create::class)
            ->set('type', 'income')
            ->set('description', 'Salário')
            ->set('person_id', $person->id)
            ->set('account_id', $account->id)
            ->set('amount', '1.000,00')
            ->set('wantsTithe', true)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('transactions', [
            'type' => 'expense',
            'category_id' => Category::where('name', 'Dízimo')->value('id'),
            'amount' => 150,
        ]);
    }

    public function test_unchecking_tithe_and_offering_creates_only_the_income(): void
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);

        Livewire::actingAs($this->admin())
            ->test(Create::class)
            ->set('type', 'income')
            ->set('description', 'Salário')
            ->set('account_id', $account->id)
            ->set('amount', '1.000,00')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(1, Transaction::count());
    }
}
