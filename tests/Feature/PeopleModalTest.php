<?php

namespace Tests\Feature;

use App\Livewire\People\Create;
use App\Livewire\People\Edit;
use App\Livewire\People\Index;
use App\Models\Person;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PeopleModalTest extends TestCase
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
        $person = Person::create(['name' => 'Alessandro', 'active' => true]);

        $this->actingAs($admin)->get(route('people.create'))->assertOk();
        $this->actingAs($admin)->get(route('people.edit', $person))->assertOk();
    }

    public function test_clicking_new_person_opens_the_modal_without_navigating(): void
    {
        $component = Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('openCreate');

        $component->assertSet('showCreateModal', true);
        $component->assertSeeHtml('Nova pessoa');
    }

    public function test_creating_a_person_through_the_modal_closes_it_and_refreshes_the_list(): void
    {
        $component = Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('openCreate');

        $component->assertSet('showCreateModal', true);

        Livewire::actingAs($this->admin())
            ->test(Create::class, ['modal' => true])
            ->set('name', 'Graciela')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('close-people-modal')
            ->assertDispatched('toast', message: 'Pessoa criada com sucesso.', icon: 'success')
            ->assertNoRedirect();

        $this->assertDatabaseHas('people', ['name' => 'Graciela']);
    }

    public function test_clicking_edit_opens_the_modal_for_that_person(): void
    {
        $person = Person::create(['name' => 'Alessandro', 'active' => true]);

        $component = Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('openEdit', $person->id);

        $component->assertSet('editingPersonId', $person->id);
        $component->assertSeeHtml('Editar pessoa');
    }

    public function test_editing_a_person_through_the_modal_closes_it_without_redirecting(): void
    {
        $person = Person::create(['name' => 'Alessandro', 'active' => true]);

        Livewire::actingAs($this->admin())
            ->test(Edit::class, ['person' => $person, 'modal' => true])
            ->set('name', 'Alessandro Leo')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('close-people-modal')
            ->assertNoRedirect();

        $this->assertDatabaseHas('people', ['id' => $person->id, 'name' => 'Alessandro Leo']);
    }

    public function test_user_without_permission_cannot_open_create_modal(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('openCreate')
            ->assertForbidden();
    }
}
