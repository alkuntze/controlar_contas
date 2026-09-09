<?php

namespace Tests\Feature;

use App\Livewire\Users\Create;
use App\Livewire\Users\Edit;
use App\Livewire\Users\Index;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class UsersModalTest extends TestCase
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
        $user = User::factory()->create();

        $this->actingAs($admin)->get(route('users.create'))->assertOk();
        $this->actingAs($admin)->get(route('users.edit', $user))->assertOk();
    }

    public function test_creating_a_user_through_the_modal_closes_it_and_refreshes_the_list(): void
    {
        Livewire::actingAs($this->admin())->test(Index::class)->call('openCreate')->assertSet('showCreateModal', true);

        Livewire::actingAs($this->admin())
            ->test(Create::class, ['modal' => true])
            ->set('name', 'Novo Usuário')
            ->set('email', 'novo@example.com')
            ->set('password', 'password123')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('close-users-modal')
            ->assertNoRedirect();

        $this->assertDatabaseHas('users', ['email' => 'novo@example.com']);
    }

    public function test_editing_a_user_through_the_modal_closes_it_without_redirecting(): void
    {
        $user = User::factory()->create(['name' => 'Alessandro']);

        Livewire::actingAs($this->admin())->test(Index::class)->call('openEdit', $user->id)->assertSet('editingUserId', $user->id);

        Livewire::actingAs($this->admin())
            ->test(Edit::class, ['user' => $user, 'modal' => true])
            ->set('name', 'Alessandro Leo')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('close-users-modal')
            ->assertNoRedirect();

        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Alessandro Leo']);
    }

    public function test_user_without_permission_cannot_open_create_modal(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)->test(Index::class)->call('openCreate')->assertForbidden();
    }
}
