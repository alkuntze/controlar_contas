<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Tela Categorias no SPA (Inertia): listagem com busca/filtros/ordenação e criar/editar/excluir em modal.
 */
class CategoriesTest extends TestCase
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

    /** @return list<string> */
    private function nomes(array $query = []): array
    {
        $nomes = [];

        $this->actingAs($this->admin())->get(route('categories.index', $query))->assertOk()
            ->assertInertia(function (Assert $page) use (&$nomes) {
                $page->component('categories/index');
                $nomes = array_column($page->toArray()['props']['categorias']['data'], 'name');
            });

        return $nomes;
    }

    public function test_listing_shows_the_parent_name_and_parent_options(): void
    {
        $salario = Category::create(['name' => 'Salário']);
        Category::create(['name' => 'PLR', 'parent_id' => $salario->id]);

        $this->actingAs($this->admin())->get(route('categories.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('categories/index')
                ->has('categorias.data', 2)
                ->has('categorias.data.0', fn (Assert $c) => $c
                    ->where('name', 'PLR')
                    ->where('parent_id', $salario->id)
                    ->where('parent_name', 'Salário')
                    ->where('active', true)
                    ->has('id'))
                ->where('opcoesPai', [
                    ['value' => $salario->id + 1, 'label' => 'PLR'],
                    ['value' => $salario->id, 'label' => 'Salário'],
                ]));
    }

    public function test_listing_sorts_filters_and_searches(): void
    {
        $salario = Category::create(['name' => 'Salário']);
        Category::create(['name' => 'PLR', 'parent_id' => $salario->id, 'active' => false]);

        $this->assertSame(['PLR', 'Salário'], $this->nomes());
        $this->assertSame(['Salário', 'PLR'], $this->nomes(['direcao' => 'desc']));
        $this->assertSame(['PLR'], $this->nomes(['pai' => (string) $salario->id]));
        $this->assertSame(['Salário'], $this->nomes(['ativo' => '1']));
        $this->assertSame(['Salário'], $this->nomes(['busca' => 'Sal']));
        $this->assertSame(['PLR', 'Salário'], $this->nomes(['pai' => 'abc']));
    }

    public function test_creating_a_category_with_a_parent_is_audited(): void
    {
        $salario = Category::create(['name' => 'Salário']);

        $this->actingAs($this->admin())
            ->from(route('categories.index'))
            ->post(route('categories.store'), ['name' => 'PLR', 'parent_id' => $salario->id, 'active' => '1'])
            ->assertRedirect(route('categories.index'))
            ->assertSessionHas('sucesso', 'Categoria criada com sucesso.');

        $plr = Category::where('name', 'PLR')->firstOrFail();
        $this->assertSame($salario->id, $plr->parent_id);
        $this->assertDatabaseHas('audit_logs', ['event' => 'created', 'auditable_id' => $plr->id, 'auditable_type' => Category::class]);
    }

    public function test_empty_parent_means_no_parent(): void
    {
        $this->actingAs($this->admin())->post(route('categories.store'), ['name' => 'Casa', 'parent_id' => '', 'active' => '1']);

        $this->assertNull(Category::where('name', 'Casa')->firstOrFail()->parent_id);
    }

    public function test_a_category_cannot_be_its_own_parent(): void
    {
        $casa = Category::create(['name' => 'Casa']);

        $this->actingAs($this->admin())
            ->put(route('categories.update', $casa), ['name' => 'Casa', 'parent_id' => $casa->id, 'active' => '1'])
            ->assertSessionHasErrors('parent_id');

        $this->assertNull($casa->fresh()->parent_id);
    }

    public function test_updating_a_category_is_audited(): void
    {
        $casa = Category::create(['name' => 'Casa']);

        $this->actingAs($this->admin())
            ->from(route('categories.index'))
            ->put(route('categories.update', $casa), ['name' => 'Casa de Bom Retiro', 'parent_id' => '', 'active' => '0'])
            ->assertRedirect(route('categories.index'))
            ->assertSessionHas('sucesso', 'Categoria atualizada com sucesso.');

        $this->assertFalse($casa->fresh()->active);
        $this->assertSame('Casa', AuditLog::where('event', 'updated')->where('auditable_id', $casa->id)->firstOrFail()->changes['name']['old']);
    }

    public function test_deleting_a_category_soft_deletes_it_and_is_audited(): void
    {
        $casa = Category::create(['name' => 'Casa']);

        $this->actingAs($this->admin())
            ->from(route('categories.index'))
            ->delete(route('categories.destroy', $casa))
            ->assertRedirect(route('categories.index'))
            ->assertSessionHas('sucesso', 'Categoria excluída com sucesso.');

        $this->assertSoftDeleted($casa);
        $this->assertDatabaseHas('audit_logs', ['event' => 'deleted', 'auditable_id' => $casa->id, 'auditable_type' => Category::class]);
        $this->assertSame([], $this->nomes());
    }

    public function test_each_action_requires_its_permission(): void
    {
        $casa = Category::create(['name' => 'Casa']);
        $semPermissao = User::factory()->create();
        $semPermissao->assignRole(Role::findOrCreate('Sem acesso'));

        $this->actingAs($semPermissao)->get(route('categories.index'))->assertForbidden();
        $this->actingAs($semPermissao)->post(route('categories.store'), ['name' => 'X'])->assertForbidden();
        $this->actingAs($semPermissao)->put(route('categories.update', $casa), ['name' => 'X'])->assertForbidden();
        $this->actingAs($semPermissao)->delete(route('categories.destroy', $casa))->assertForbidden();

        $this->assertNotSoftDeleted($casa);
    }
}
