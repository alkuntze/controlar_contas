<?php

namespace Tests\Feature;

use App\Livewire\Roles\Create;
use App\Livewire\Roles\Edit;
use App\Livewire\Roles\Index;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RolesModalTest extends TestCase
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
        $role = Role::findOrCreate('Zebra');

        $this->actingAs($admin)->get(route('roles.create'))->assertOk();
        $this->actingAs($admin)->get(route('roles.edit', $role))->assertOk();
    }

    public function test_creating_a_role_through_the_modal_closes_it_and_refreshes_the_list(): void
    {
        Livewire::actingAs($this->admin())->test(Index::class)->call('openCreate')->assertSet('showCreateModal', true);

        Livewire::actingAs($this->admin())
            ->test(Create::class, ['modal' => true])
            ->set('name', 'Financeiro')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('close-roles-modal')
            ->assertNoRedirect();

        $this->assertDatabaseHas('roles', ['name' => 'Financeiro']);
    }

    public function test_editing_a_role_through_the_modal_closes_it_without_redirecting(): void
    {
        $role = Role::findOrCreate('Zebra');

        Livewire::actingAs($this->admin())->test(Index::class)->call('openEdit', $role->id)->assertSet('editingRoleId', $role->id);

        Livewire::actingAs($this->admin())
            ->test(Edit::class, ['role' => $role, 'modal' => true])
            ->set('name', 'Zebra Renomeada')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('close-roles-modal')
            ->assertNoRedirect();

        $this->assertDatabaseHas('roles', ['id' => $role->id, 'name' => 'Zebra Renomeada']);
    }

    public function test_user_without_permission_cannot_open_create_modal(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)->test(Index::class)->call('openCreate')->assertForbidden();
    }
}
