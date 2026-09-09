<?php

namespace Tests\Feature;

use App\Livewire\Accounts\Create;
use App\Livewire\Accounts\Edit;
use App\Livewire\Accounts\Index;
use App\Models\Account;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AccountsModalTest extends TestCase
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
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking', 'active' => true]);

        $this->actingAs($admin)->get(route('accounts.create'))->assertOk();
        $this->actingAs($admin)->get(route('accounts.edit', $account))->assertOk();
    }

    public function test_creating_an_account_through_the_modal_closes_it_and_refreshes_the_list(): void
    {
        Livewire::actingAs($this->admin())->test(Index::class)->call('openCreate')->assertSet('showCreateModal', true);

        Livewire::actingAs($this->admin())
            ->test(Create::class, ['modal' => true])
            ->set('name', 'NUBANK')
            ->set('type', 'checking')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('close-accounts-modal')
            ->assertNoRedirect();

        $this->assertDatabaseHas('accounts', ['name' => 'NUBANK']);
    }

    public function test_editing_an_account_through_the_modal_closes_it_without_redirecting(): void
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking', 'active' => true]);

        Livewire::actingAs($this->admin())->test(Index::class)->call('openEdit', $account->id)->assertSet('editingAccountId', $account->id);

        Livewire::actingAs($this->admin())
            ->test(Edit::class, ['account' => $account, 'modal' => true])
            ->set('name', 'BB-ALK-NOVO')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('close-accounts-modal')
            ->assertNoRedirect();

        $this->assertDatabaseHas('accounts', ['id' => $account->id, 'name' => 'BB-ALK-NOVO']);
    }

    public function test_user_without_permission_cannot_open_create_modal(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)->test(Index::class)->call('openCreate')->assertForbidden();
    }
}
