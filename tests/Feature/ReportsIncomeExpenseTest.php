<?php

namespace Tests\Feature;

use App\Livewire\Reports\IncomeExpense;
use App\Models\Account;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ReportsIncomeExpenseTest extends TestCase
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

    public function test_reports_landing_page_links_to_income_expense_report(): void
    {
        $response = $this->actingAs($this->admin())->get(route('reports.index'));

        $response->assertOk();
        $response->assertSee(route('reports.income-expense'), false);
    }

    public function test_report_shows_transactions_and_totals_for_the_current_month(): void
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);
        $category = Category::create(['name' => 'Salário']);

        Transaction::create([
            'type' => 'income', 'account_id' => $account->id, 'category_id' => $category->id,
            'description' => 'Salário', 'competency_date' => now(), 'amount' => 5000,
        ]);
        Transaction::create([
            'type' => 'expense', 'account_id' => $account->id, 'category_id' => $category->id,
            'description' => 'Aluguel', 'competency_date' => now(), 'amount' => 1700,
        ]);
        Transaction::create([
            'type' => 'expense', 'account_id' => $account->id, 'category_id' => $category->id,
            'description' => 'Mês passado', 'competency_date' => now()->subMonth(), 'amount' => 999,
        ]);

        $response = $this->actingAs($this->admin())->get(route('reports.income-expense'));

        $response->assertOk();
        $response->assertSee('Salário');
        $response->assertSee('Aluguel');
        $response->assertDontSee('Mês passado');
        $response->assertSee('R$ 5.000,00', false);
        $response->assertSee('R$ -1.700,00', false);
        $response->assertSee('R$ 3.300,00', false);
    }

    public function test_filters_narrow_down_the_report(): void
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);
        $category = Category::create(['name' => 'Salário']);

        Transaction::create([
            'type' => 'income', 'account_id' => $account->id, 'category_id' => $category->id,
            'description' => 'Salário', 'competency_date' => now(), 'amount' => 5000,
        ]);
        Transaction::create([
            'type' => 'expense', 'account_id' => $account->id, 'category_id' => $category->id,
            'description' => 'Aluguel', 'competency_date' => now(), 'amount' => 1700,
        ]);

        $component = Livewire::actingAs($this->admin())
            ->test(IncomeExpense::class)
            ->set('filterType', 'income');

        $this->assertSame(['Salário'], $component->viewData('transactions')->pluck('description')->all());
    }

    public function test_export_pdf_triggers_a_file_download(): void
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);
        Transaction::create([
            'type' => 'income', 'account_id' => $account->id,
            'description' => 'Salário', 'competency_date' => now(), 'amount' => 5000,
        ]);

        Livewire::actingAs($this->admin())
            ->test(IncomeExpense::class)
            ->call('exportPdf')
            ->assertFileDownloaded('entradas-e-saidas-'.now()->format('Y-m').'.pdf');
    }

    public function test_export_excel_triggers_a_file_download(): void
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);
        Transaction::create([
            'type' => 'income', 'account_id' => $account->id,
            'description' => 'Salário', 'competency_date' => now(), 'amount' => 5000,
        ]);

        Livewire::actingAs($this->admin())
            ->test(IncomeExpense::class)
            ->call('exportExcel')
            ->assertFileDownloaded('entradas-e-saidas-'.now()->format('Y-m').'.xlsx');
    }

    public function test_usuario_without_permission_cannot_access_reports(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('reports.index'))->assertForbidden();
        $this->actingAs($user)->get(route('reports.income-expense'))->assertForbidden();
    }
}
