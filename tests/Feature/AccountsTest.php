<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Tela Contas no SPA (Inertia): listagem com busca/filtros/ordenação e criar/editar/excluir em modal.
 */
class AccountsTest extends TestCase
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

        $this->actingAs($this->admin())->get(route('accounts.index', $query))->assertOk()
            ->assertInertia(function (Assert $page) use (&$nomes) {
                $page->component('accounts/index');
                $nomes = array_column($page->toArray()['props']['contas']['data'], 'name');
            });

        return $nomes;
    }

    public function test_listing_shows_the_translated_type_and_the_type_options(): void
    {
        Account::create(['name' => 'BB-ALK', 'type' => 'checking', 'institution' => 'Banco do Brasil']);

        $this->actingAs($this->admin())->get(route('accounts.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('accounts/index')
                ->has('contas.data.0', fn (Assert $c) => $c
                    ->where('name', 'BB-ALK')
                    ->where('type', 'checking')
                    ->where('type_label', 'Conta corrente')
                    ->where('institution', 'Banco do Brasil')
                    ->where('active', true)
                    ->has('id'))
                ->has('tipos', count(Account::TYPES))
                ->where('tipos.0', ['value' => 'checking', 'label' => 'Conta corrente']));
    }

    public function test_listing_sorts_filters_and_searches(): void
    {
        Account::create(['name' => 'BB-ALK', 'type' => 'checking', 'institution' => 'Banco do Brasil']);
        Account::create(['name' => 'ALELO', 'type' => 'meal_voucher', 'active' => false]);

        $this->assertSame(['ALELO', 'BB-ALK'], $this->nomes());
        $this->assertSame(['BB-ALK', 'ALELO'], $this->nomes(['direcao' => 'desc']));
        $this->assertSame(['ALELO'], $this->nomes(['tipo' => 'meal_voucher']));
        $this->assertSame(['BB-ALK'], $this->nomes(['ativo' => '1']));
        // A busca procura no nome e na instituição.
        $this->assertSame(['BB-ALK'], $this->nomes(['busca' => 'Brasil']));
        // Valores inválidos são ignorados.
        $this->assertSame(['ALELO', 'BB-ALK'], $this->nomes(['tipo' => 'xyz', 'ordem' => 'id; drop']));
    }

    public function test_deleted_accounts_are_not_listed(): void
    {
        Account::create(['name' => 'BB-ALK', 'type' => 'checking'])->delete();

        $this->assertSame([], $this->nomes());
    }

    public function test_creating_an_account_goes_back_with_a_message_and_is_audited(): void
    {
        $this->actingAs($this->admin())
            ->from(route('accounts.index'))
            ->post(route('accounts.store'), ['name' => 'Nubank', 'type' => 'credit_card', 'institution' => '', 'active' => '1'])
            ->assertRedirect(route('accounts.index'))
            ->assertSessionHas('sucesso', 'Conta criada com sucesso.');

        $conta = Account::where('name', 'Nubank')->firstOrFail();
        $this->assertSame('credit_card', $conta->type);
        $this->assertNull($conta->institution);
        $this->assertDatabaseHas('audit_logs', ['event' => 'created', 'auditable_id' => $conta->id, 'auditable_type' => Account::class]);
    }

    public function test_type_must_be_one_of_the_known_types(): void
    {
        $this->actingAs($this->admin())
            ->post(route('accounts.store'), ['name' => 'X', 'type' => 'bitcoin'])
            ->assertSessionHasErrors('type');

        $this->assertDatabaseCount('accounts', 0);
    }

    public function test_updating_an_account_is_audited(): void
    {
        $conta = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);

        $this->actingAs($this->admin())
            ->from(route('accounts.index'))
            ->put(route('accounts.update', $conta), ['name' => 'BB Poupança', 'type' => 'savings', 'institution' => 'BB', 'active' => '0'])
            ->assertRedirect(route('accounts.index'))
            ->assertSessionHas('sucesso', 'Conta atualizada com sucesso.');

        $conta->refresh();
        $this->assertSame(['BB Poupança', 'savings', 'BB', false], [$conta->name, $conta->type, $conta->institution, $conta->active]);
        $this->assertSame('BB-ALK', AuditLog::where('event', 'updated')->where('auditable_id', $conta->id)->firstOrFail()->changes['name']['old']);
    }

    public function test_deleting_an_account_soft_deletes_it_and_is_audited(): void
    {
        $conta = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);

        $this->actingAs($this->admin())
            ->from(route('accounts.index'))
            ->delete(route('accounts.destroy', $conta))
            ->assertRedirect(route('accounts.index'))
            ->assertSessionHas('sucesso', 'Conta excluída com sucesso.');

        $this->assertSoftDeleted($conta);
        $this->assertDatabaseHas('audit_logs', ['event' => 'deleted', 'auditable_id' => $conta->id, 'auditable_type' => Account::class]);
    }

    public function test_each_action_requires_its_permission(): void
    {
        $conta = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);
        $semPermissao = User::factory()->create();
        $semPermissao->assignRole(Role::findOrCreate('Sem acesso'));

        $this->actingAs($semPermissao)->get(route('accounts.index'))->assertForbidden();
        $this->actingAs($semPermissao)->post(route('accounts.store'), ['name' => 'X', 'type' => 'cash'])->assertForbidden();
        $this->actingAs($semPermissao)->put(route('accounts.update', $conta), ['name' => 'X', 'type' => 'cash'])->assertForbidden();
        $this->actingAs($semPermissao)->delete(route('accounts.destroy', $conta))->assertForbidden();

        $this->assertNotSoftDeleted($conta);
        $this->assertSame('BB-ALK', $conta->fresh()->name);
    }
}
