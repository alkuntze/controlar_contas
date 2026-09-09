<?php

namespace Tests\Feature;

use App\Livewire\Categories\Create;
use App\Livewire\Categories\Edit;
use App\Livewire\Categories\Index;
use App\Models\Category;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CategoriesModalTest extends TestCase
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

    public function test_direct_urls_to_create_and_edit_still_work(): void
    {
        $admin = $this->admin();
        $category = Category::create(['name' => 'Mercado', 'type' => 'expense', 'active' => true]);

        $this->actingAs($admin)->get(route('categories.create'))->assertOk();
        $this->actingAs($admin)->get(route('categories.edit', $category))->assertOk();
    }

    public function test_creating_a_category_through_the_modal_closes_it_and_refreshes_the_list(): void
    {
        Livewire::actingAs($this->admin())->test(Index::class)->call('openCreate')->assertSet('showCreateModal', true);

        Livewire::actingAs($this->admin())
            ->test(Create::class, ['modal' => true])
            ->set('name', 'Farmácia')
            ->set('type', 'expense')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('close-categories-modal')
            ->assertNoRedirect();

        $this->assertDatabaseHas('categories', ['name' => 'Farmácia']);
    }

    public function test_editing_a_category_through_the_modal_closes_it_without_redirecting(): void
    {
        $category = Category::create(['name' => 'Mercado', 'type' => 'expense', 'active' => true]);

        Livewire::actingAs($this->admin())->test(Index::class)->call('openEdit', $category->id)->assertSet('editingCategoryId', $category->id);

        Livewire::actingAs($this->admin())
            ->test(Edit::class, ['category' => $category, 'modal' => true])
            ->set('name', 'Supermercado')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('close-categories-modal')
            ->assertNoRedirect();

        $this->assertDatabaseHas('categories', ['id' => $category->id, 'name' => 'Supermercado']);
    }

    public function test_user_without_permission_cannot_open_create_modal(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)->test(Index::class)->call('openCreate')->assertForbidden();
    }
}
