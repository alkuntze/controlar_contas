<?php

namespace Tests\Feature;

use App\Livewire\Permissions\Create;
use App\Livewire\Permissions\Edit;
use App\Livewire\Permissions\Index;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class PermissionsModalTest extends TestCase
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
        $permission = Permission::findOrCreate('custom_permission');

        $this->actingAs($admin)->get(route('permissions.create'))->assertOk();
        $this->actingAs($admin)->get(route('permissions.edit', $permission))->assertOk();
    }

    public function test_creating_a_permission_through_the_modal_closes_it_and_refreshes_the_list(): void
    {
        Livewire::actingAs($this->admin())->test(Index::class)->call('openCreate')->assertSet('showCreateModal', true);

        Livewire::actingAs($this->admin())
            ->test(Create::class, ['modal' => true])
            ->set('name', 'custom_action')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('close-permissions-modal')
            ->assertNoRedirect();

        $this->assertDatabaseHas('permissions', ['name' => 'custom_action']);
    }

    public function test_editing_a_permission_through_the_modal_closes_it_without_redirecting(): void
    {
        $permission = Permission::findOrCreate('custom_permission');

        Livewire::actingAs($this->admin())->test(Index::class)->call('openEdit', $permission->id)->assertSet('editingPermissionId', $permission->id);

        Livewire::actingAs($this->admin())
            ->test(Edit::class, ['permission' => $permission, 'modal' => true])
            ->set('name', 'custom_permission_renamed')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('close-permissions-modal')
            ->assertNoRedirect();

        $this->assertDatabaseHas('permissions', ['id' => $permission->id, 'name' => 'custom_permission_renamed']);
    }

    public function test_user_without_permission_cannot_open_create_modal(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)->test(Index::class)->call('openCreate')->assertForbidden();
    }
}
