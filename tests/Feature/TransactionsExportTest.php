<?php

namespace Tests\Feature;

use App\Livewire\Transactions\Index as TransactionsIndex;
use App\Models\Account;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TransactionsExportTest extends TestCase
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

    public function test_listing_shows_totals_and_export_buttons(): void
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);

        Transaction::create([
            'type' => 'income', 'account_id' => $account->id,
            'description' => 'Salário', 'competency_date' => now(), 'amount' => 5000,
        ]);
        Transaction::create([
            'type' => 'expense', 'account_id' => $account->id,
            'description' => 'Aluguel', 'competency_date' => now(), 'amount' => 1700,
            'paid_at' => now(),
        ]);

        $response = $this->actingAs($this->admin())->get(route('transactions.index'));

        $response->assertOk();
        $response->assertSee('wire:click="exportPdf"', false);
        $response->assertSee('wire:click="exportExcel"', false);
        $response->assertSee('R$ 5.000,00', false);
        $response->assertSee('R$ -1.700,00', false);
        $response->assertSee('R$ 3.300,00', false);
    }

    public function test_totals_respect_the_active_filters(): void
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);

        Transaction::create([
            'type' => 'income', 'account_id' => $account->id,
            'description' => 'Salário', 'competency_date' => now(), 'amount' => 5000,
        ]);
        Transaction::create([
            'type' => 'expense', 'account_id' => $account->id,
            'description' => 'Aluguel (pago)', 'competency_date' => now(), 'amount' => 1700,
            'paid_at' => now(),
        ]);
        Transaction::create([
            'type' => 'expense', 'account_id' => $account->id,
            'description' => 'Água (pendente)', 'competency_date' => now(), 'amount' => 150,
        ]);

        $component = Livewire::actingAs($this->admin())
            ->test(TransactionsIndex::class)
            ->set('filterType', 'expense');

        $this->assertSame(0.0, $component->viewData('income'));
        $this->assertSame(1700.0, $component->viewData('expense'));
        $this->assertSame(150.0, $component->viewData('projectedExpense'));
    }

    public function test_export_pdf_triggers_a_file_download(): void
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);
        Transaction::create([
            'type' => 'income', 'account_id' => $account->id,
            'description' => 'Salário', 'competency_date' => now(), 'amount' => 5000,
        ]);

        Livewire::actingAs($this->admin())
            ->test(TransactionsIndex::class)
            ->call('exportPdf')
            ->assertFileDownloaded('lancamentos-'.now()->format('Y-m').'.pdf');
    }

    public function test_export_excel_triggers_a_file_download(): void
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);
        Transaction::create([
            'type' => 'income', 'account_id' => $account->id,
            'description' => 'Salário', 'competency_date' => now(), 'amount' => 5000,
        ]);

        Livewire::actingAs($this->admin())
            ->test(TransactionsIndex::class)
            ->call('exportExcel')
            ->assertFileDownloaded('lancamentos-'.now()->format('Y-m').'.xlsx');
    }

    public function test_export_pdf_respects_group_by_category(): void
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);
        Transaction::create([
            'type' => 'income', 'account_id' => $account->id,
            'description' => 'Salário', 'competency_date' => now(), 'amount' => 5000,
        ]);

        Livewire::actingAs($this->admin())
            ->test(TransactionsIndex::class)
            ->set('groupByCategory', true)
            ->call('exportPdf')
            ->assertFileDownloaded('lancamentos-'.now()->format('Y-m').'.pdf');
    }

    public function test_export_excel_respects_group_by_category(): void
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);
        Transaction::create([
            'type' => 'income', 'account_id' => $account->id,
            'description' => 'Salário', 'competency_date' => now(), 'amount' => 5000,
        ]);

        Livewire::actingAs($this->admin())
            ->test(TransactionsIndex::class)
            ->set('groupByCategory', true)
            ->call('exportExcel')
            ->assertFileDownloaded('lancamentos-'.now()->format('Y-m').'.xlsx');
    }
}
