<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Person;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Tela Pessoas no SPA (Inertia): listagem com busca/filtro/ordenação e criar/editar/excluir em modal.
 */
class PeopleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->assignRole('Administrador');

        return $admin;
    }

    /** @return list<string> */
    private function nomes(array $query = []): array
    {
        $nomes = [];

        $this->actingAs($this->admin())
            ->get(route('people.index', $query))
            ->assertOk()
            ->assertInertia(function (Assert $page) use (&$nomes) {
                $page->component('people/index');
                $nomes = array_column($page->toArray()['props']['pessoas']['data'], 'name');
            });

        return $nomes;
    }

    public function test_listing_is_an_inertia_page_sorted_by_name(): void
    {
        Person::create(['name' => 'Beatriz', 'active' => true]);
        Person::create(['name' => 'Alessandro', 'active' => false]);

        $this->actingAs($this->admin())->get(route('people.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('people/index')
                ->where('filtros', ['busca' => '', 'ativo' => '', 'ordem' => 'name', 'direcao' => 'asc'])
                ->has('pessoas.data', 2)
                ->has('pessoas.data.0', fn (Assert $p) => $p->where('name', 'Alessandro')->where('active', false)->has('id'))
                ->where('pessoas.total', 2));

        $this->assertSame(['Alessandro', 'Beatriz'], $this->nomes());
    }

    public function test_listing_sorts_filters_and_searches(): void
    {
        Person::create(['name' => 'Beatriz', 'active' => true]);
        Person::create(['name' => 'Alessandro', 'active' => false]);

        $this->assertSame(['Beatriz', 'Alessandro'], $this->nomes(['direcao' => 'desc']));
        $this->assertSame(['Beatriz'], $this->nomes(['ativo' => '1']));
        $this->assertSame(['Alessandro'], $this->nomes(['ativo' => '0']));
        $this->assertSame(['Alessandro'], $this->nomes(['busca' => 'Ales']));
        // Coluna de ordenação inválida cai no padrão (nome), sem erro de SQL.
        $this->assertSame(['Alessandro', 'Beatriz'], $this->nomes(['ordem' => 'id; drop table people']));
    }

    public function test_listing_paginates_with_the_per_page_choice(): void
    {
        foreach (range(1, 12) as $i) {
            Person::create(['name' => sprintf('Pessoa %02d', $i), 'active' => true]);
        }

        $this->actingAs($this->admin())->get(route('people.index', ['por_pagina' => 10, 'page' => 2]))
            ->assertInertia(fn (Assert $page) => $page
                ->has('pessoas.data', 2)
                ->where('pessoas.current_page', 2)
                ->where('pessoas.per_page', 10)
                ->where('pessoas.total', 12));
    }

    public function test_creating_a_person_goes_back_with_a_message_and_is_audited(): void
    {
        $this->actingAs($this->admin())
            ->from(route('people.index'))
            ->post(route('people.store'), ['name' => 'Graciela', 'active' => '1'])
            ->assertRedirect(route('people.index'))
            ->assertSessionHas('sucesso', 'Pessoa criada com sucesso.');

        $person = Person::where('name', 'Graciela')->firstOrFail();
        $this->assertTrue($person->active);
        $this->assertDatabaseHas('audit_logs', ['event' => 'created', 'auditable_id' => $person->id]);
    }

    public function test_an_inactive_person_can_be_created(): void
    {
        $this->actingAs($this->admin())->post(route('people.store'), ['name' => 'Ana', 'active' => '0']);

        $this->assertFalse(Person::where('name', 'Ana')->firstOrFail()->active);
    }

    public function test_name_is_required(): void
    {
        $this->actingAs($this->admin())
            ->from(route('people.index'))
            ->post(route('people.store'), ['name' => '', 'active' => '1'])
            ->assertRedirect(route('people.index'))
            ->assertSessionHasErrors(['name' => 'O campo nome é obrigatório.']);

        $this->assertDatabaseCount('people', 0);
    }

    public function test_updating_a_person_is_audited_with_old_and_new_values(): void
    {
        $person = Person::create(['name' => 'Alessandro', 'active' => true]);

        $this->actingAs($this->admin())
            ->from(route('people.index'))
            ->put(route('people.update', $person), ['name' => 'Alessandro Leo', 'active' => '0'])
            ->assertRedirect(route('people.index'))
            ->assertSessionHas('sucesso', 'Pessoa atualizada com sucesso.');

        $person->refresh();
        $this->assertSame('Alessandro Leo', $person->name);
        $this->assertFalse($person->active);

        $log = AuditLog::where('event', 'updated')->where('auditable_id', $person->id)->firstOrFail();
        $this->assertSame('Alessandro', $log->changes['name']['old']);
    }

    public function test_deleting_a_person_is_audited(): void
    {
        $person = Person::create(['name' => 'Alessandro', 'active' => true]);

        $this->actingAs($this->admin())
            ->from(route('people.index'))
            ->delete(route('people.destroy', $person))
            ->assertRedirect(route('people.index'))
            ->assertSessionHas('sucesso', 'Pessoa excluída com sucesso.');

        $this->assertDatabaseMissing('people', ['id' => $person->id]);
        $this->assertDatabaseHas('audit_logs', ['event' => 'deleted', 'auditable_id' => $person->id]);
    }

    public function test_each_action_requires_its_permission(): void
    {
        $person = Person::create(['name' => 'Alessandro', 'active' => true]);
        $semPermissao = User::factory()->create();
        $semPermissao->assignRole(Role::findOrCreate('Sem acesso'));

        $this->actingAs($semPermissao)->get(route('people.index'))->assertForbidden();
        $this->actingAs($semPermissao)->post(route('people.store'), ['name' => 'X'])->assertForbidden();
        $this->actingAs($semPermissao)->put(route('people.update', $person), ['name' => 'X'])->assertForbidden();
        $this->actingAs($semPermissao)->delete(route('people.destroy', $person))->assertForbidden();

        $this->assertDatabaseHas('people', ['id' => $person->id, 'name' => 'Alessandro']);
    }

    public function test_guest_is_sent_to_login(): void
    {
        $this->get(route('people.index'))->assertRedirect(route('login'));
    }
}
