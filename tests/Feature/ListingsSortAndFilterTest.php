<?php

namespace Tests\Feature;

use App\Livewire\Accounts\Index as AccountsIndex;
use App\Livewire\Categories\Index as CategoriesIndex;
use App\Livewire\People\Index as PeopleIndex;
use App\Livewire\Permissions\Index as PermissionsIndex;
use App\Livewire\Roles\Index as RolesIndex;
use App\Livewire\Users\Index as UsersIndex;
use App\Models\Account;
use App\Models\Category;
use App\Models\Person;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ListingsSortAndFilterTest extends TestCase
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

    public function test_people_listing_is_reactive_sortable_and_filterable(): void
    {
        Person::create(['name' => 'Beatriz', 'active' => true]);
        Person::create(['name' => 'Alessandro', 'active' => false]);

        $response = $this->actingAs($this->admin())->get(route('people.index'));
        $response->assertOk();
        $response->assertSee('wire:model.live.debounce.300ms="search"', false);
        $response->assertSee('wire:model.live="filterActive"', false);
        $response->assertSee("wire:click=\"sort('name')\"", false);

        $component = Livewire::actingAs($this->admin())->test(PeopleIndex::class);
        $this->assertSame(['Alessandro', 'Beatriz'], $component->viewData('people')->pluck('name')->all());

        $component->call('sort', 'name');
        $this->assertSame(['Beatriz', 'Alessandro'], $component->viewData('people')->pluck('name')->all());

        $component->set('filterActive', '1');
        $this->assertSame(['Beatriz'], $component->viewData('people')->pluck('name')->all());

        $component->set('filterActive', '')->set('search', 'Ales');
        $this->assertSame(['Alessandro'], $component->viewData('people')->pluck('name')->all());
    }

    public function test_accounts_listing_is_reactive_sortable_and_filterable(): void
    {
        Account::create(['name' => 'BB-ALK', 'type' => 'checking']);
        Account::create(['name' => 'ALELO', 'type' => 'meal_voucher']);

        $response = $this->actingAs($this->admin())->get(route('accounts.index'));
        $response->assertOk();
        $response->assertSee('wire:model.live="filterType"', false);
        $response->assertSee("wire:click=\"sort('type')\"", false);

        $component = Livewire::actingAs($this->admin())->test(AccountsIndex::class)
            ->set('filterType', 'meal_voucher');
        $this->assertSame(['ALELO'], $component->viewData('accounts')->pluck('name')->all());
    }

    public function test_categories_listing_is_reactive_sortable_and_filterable(): void
    {
        Category::create(['name' => 'Salário', 'type' => 'income']);
        Category::create(['name' => 'Aluguel', 'type' => 'expense']);

        $response = $this->actingAs($this->admin())->get(route('categories.index'));
        $response->assertOk();
        $response->assertSee('wire:model.live="filterType"', false);
        $response->assertSee('wire:model.live="filterParent"', false);

        $component = Livewire::actingAs($this->admin())->test(CategoriesIndex::class)
            ->set('filterType', 'income');
        $this->assertSame(['Salário'], $component->viewData('categories')->pluck('name')->all());
    }

    public function test_recurring_bills_listing_has_filters_and_sorting(): void
    {
        $response = $this->actingAs($this->admin())->get(route('recurring-bills.index'));
        $response->assertOk();
        $response->assertSee('wire:model.live="filterCategory"', false);
        $response->assertSee('wire:model.live="filterAccount"', false);
        $response->assertSee('wire:model.live="filterPerson"', false);
        $response->assertSee("wire:click=\"sort('due_day')\"", false);
    }

    public function test_users_listing_is_reactive_sortable_and_filterable(): void
    {
        $usuario = User::factory()->create(['name' => 'Zeca']);
        $usuario->assignRole('Usuário');

        $response = $this->actingAs($this->admin())->get(route('users.index'));
        $response->assertOk();
        $response->assertSee('wire:model.live="filterRole"', false);
        $response->assertSee("wire:click=\"sort('email')\"", false);

        $component = Livewire::actingAs($this->admin())->test(UsersIndex::class)
            ->set('filterRole', 'Usuário');
        $this->assertSame(['Zeca'], $component->viewData('users')->pluck('name')->all());
    }

    public function test_roles_listing_is_reactive_sortable_and_filterable(): void
    {
        Role::findOrCreate('Zebra');

        $response = $this->actingAs($this->admin())->get(route('roles.index'));
        $response->assertOk();
        $response->assertSee('wire:model.live.debounce.300ms="search"', false);
        $response->assertSee("wire:click=\"sort('name')\"", false);

        $component = Livewire::actingAs($this->admin())->test(RolesIndex::class)->set('search', 'Zebra');
        $this->assertSame(['Zebra'], $component->viewData('roles')->pluck('name')->all());
    }

    public function test_permissions_listing_is_reactive_sortable_and_filterable(): void
    {
        Permission::findOrCreate('custom_permission');

        $response = $this->actingAs($this->admin())->get(route('permissions.index'));
        $response->assertOk();
        $response->assertSee('wire:model.live.debounce.300ms="search"', false);
        $response->assertSee("wire:click=\"sort('name')\"", false);

        $component = Livewire::actingAs($this->admin())->test(PermissionsIndex::class)->set('search', 'custom_permission');
        $this->assertSame(['custom_permission'], $component->viewData('permissions')->pluck('name')->all());
    }
}
