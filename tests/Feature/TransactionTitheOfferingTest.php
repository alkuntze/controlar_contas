<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Category;
use App\Models\Person;
use App\Models\TitheSetting;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionTitheOfferingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);

        Category::create(['name' => 'Dízimo']);
        Category::create(['name' => 'Oferta']);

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

    /** Envia o formulário de Nova entrada (os campos vazios vêm como "", como no navegador). */
    private function salvar(array $campos)
    {
        $mapa = [
            'wantsTithe' => 'wants_tithe', 'wantsOffering' => 'wants_offering', 'offeringMode' => 'offering_mode',
            'offeringPercent' => 'offering_percent', 'offeringValue' => 'offering_value',
        ];
        $dados = ['type' => 'income', 'description' => 'Salário', 'competency_date' => '2026-12-01', 'person_id' => '', 'wants_tithe' => '0', 'wants_offering' => '0'];

        foreach ($campos as $campo => $valor) {
            $dados[$mapa[$campo] ?? $campo] = is_bool($valor) ? ($valor ? '1' : '0') : $valor;
        }

        return $this->actingAs($this->admin())->post(route('transactions.store'), $dados);
    }

    public function test_tithe_preview_table_uses_the_settings(): void
    {
        $person = Person::create(['name' => 'Alessandro', 'active' => true]);
        TitheSetting::create(['person_id' => $person->id, 'tithe_percent' => 15, 'offering_percent' => 3, 'active' => true, 'effective_from' => '2026-01-01']);

        $props = $this->actingAs($this->admin())->get(route('transactions.index'))->viewData('page')['props'];

        $this->assertSame(['dizimo' => 10.0, 'oferta' => 2.0], $props['dizimo']['geral']);
        $this->assertSame(['dizimo' => 15.0, 'oferta' => 3.0], $props['dizimo'][(string) $person->id]);
    }

    public function test_tithe_is_ignored_for_expenses(): void
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);

        $this->salvar(['type' => 'expense', 'account_id' => $account->id, 'amount' => '1.000,00', 'wantsTithe' => true, 'wantsOffering' => true, 'offeringMode' => 'percent'])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, Transaction::count());
    }

    public function test_tithe_is_not_generated_when_editing_an_income(): void
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);
        $entrada = Transaction::create(['type' => 'income', 'account_id' => $account->id, 'description' => 'Salário', 'competency_date' => now(), 'amount' => 1000]);

        $this->actingAs($this->admin())->put(route('transactions.update', $entrada), [
            'type' => 'income', 'description' => 'Salário', 'account_id' => $account->id, 'amount' => '1.000,00',
            'competency_date' => '2026-12-01', 'wants_tithe' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, Transaction::count());
    }

    public function test_creating_income_with_tithe_creates_a_linked_expense_at_ten_percent(): void
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);
        $person = Person::create(['name' => 'Alessandro', 'active' => true]);

        $this->salvar(['type' => 'income', 'description' => 'Salário', 'person_id' => $person->id, 'account_id' => $account->id, 'amount' => '1.000,00', 'wantsTithe' => true])
            ->assertSessionHasNoErrors();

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

        $this->salvar(['type' => 'income', 'description' => 'Salário', 'account_id' => $account->id, 'amount' => '1.000,00', 'wantsOffering' => true])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('transactions', [
            'type' => 'expense',
            'category_id' => Category::where('name', 'Oferta')->value('id'),
            'amount' => 20,
        ]);
    }

    public function test_offering_by_custom_percent_overrides_default(): void
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);

        $this->salvar(['type' => 'income', 'description' => 'Salário', 'account_id' => $account->id, 'amount' => '1.000,00', 'wantsOffering' => true, 'offeringMode' => 'percent', 'offeringPercent' => '5'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('transactions', [
            'type' => 'expense',
            'category_id' => Category::where('name', 'Oferta')->value('id'),
            'amount' => 50,
        ]);
    }

    public function test_offering_by_fixed_value(): void
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);

        $this->salvar(['type' => 'income', 'description' => 'Salário', 'account_id' => $account->id, 'amount' => '1.000,00', 'wantsOffering' => true, 'offeringMode' => 'value', 'offeringValue' => '75,00'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('transactions', [
            'type' => 'expense',
            'category_id' => Category::where('name', 'Oferta')->value('id'),
            'amount' => 75,
        ]);
    }

    public function test_offering_fixed_value_cannot_exceed_the_entry_amount(): void
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);

        $this->salvar(['type' => 'income', 'description' => 'Salário', 'account_id' => $account->id, 'amount' => '1.000,00', 'wantsOffering' => true, 'offeringMode' => 'value', 'offeringValue' => '1.000,01'])
            ->assertSessionHasErrors(['offering_value']);

        $this->assertDatabaseMissing('transactions', [
            'category_id' => Category::where('name', 'Oferta')->value('id'),
        ]);
    }

    public function test_an_invalid_offering_blocks_the_whole_income_with_a_clear_message(): void
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);

        $this->salvar(['type' => 'income', 'account_id' => $account->id, 'amount' => '1.000,00', 'wantsOffering' => true, 'offeringMode' => 'value', 'offeringValue' => '1.000,01'])
            ->assertSessionHasErrors(['offering_value' => 'O valor da oferta não pode ser maior que o valor da entrada.']);

        $this->salvar(['type' => 'income', 'account_id' => $account->id, 'amount' => '1.000,00', 'wantsOffering' => true, 'offeringMode' => 'value', 'offeringValue' => ''])
            ->assertSessionHasErrors(['offering_value']);

        $this->assertSame(0, Transaction::count());
    }

    public function test_offering_fixed_value_equal_to_the_entry_amount_is_allowed(): void
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);

        $this->salvar(['type' => 'income', 'description' => 'Salário', 'account_id' => $account->id, 'amount' => '1.000,00', 'wantsOffering' => true, 'offeringMode' => 'value', 'offeringValue' => '1.000,00'])
            ->assertSessionHasNoErrors();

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

        $this->salvar(['type' => 'income', 'description' => 'Salário', 'person_id' => $person->id, 'account_id' => $account->id, 'amount' => '1.000,00', 'wantsTithe' => true])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('transactions', [
            'type' => 'expense',
            'category_id' => Category::where('name', 'Dízimo')->value('id'),
            'amount' => 150,
        ]);
    }

    public function test_unchecking_tithe_and_offering_creates_only_the_income(): void
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);

        $this->salvar(['type' => 'income', 'description' => 'Salário', 'account_id' => $account->id, 'amount' => '1.000,00'])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, Transaction::count());
    }
}
