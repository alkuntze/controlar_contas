<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\Category;
use App\Models\Person;
use App\Models\RecurringBill;
use Illuminate\Database\Seeder;

class RecurringBillsSeeder extends Seeder
{
    /**
     * Bloco "SAÍDAS FIXAS" da planilha "Controle de contas" (setembro/2026).
     * Datas de início são um placeholder (2026-01-01) — ajuste conforme o
     * início real de cada conta/financiamento, se necessário.
     */
    public function run(): void
    {
        $bills = [
            ['description' => 'Cartão de Crédito', 'category' => 'Cartão de Crédito', 'account' => 'CARTAO-CREDITO-BB-ALK', 'person' => null, 'due_day' => 9],
            ['description' => 'Escola Adv. Costa e Silva', 'category' => 'Lívia', 'account' => 'BTG-ALK-PF', 'person' => 'Lívia', 'due_day' => 7],
            ['description' => 'Aulas de Violino', 'category' => 'Lívia', 'account' => 'BTG-ALK-PF', 'person' => 'Lívia', 'due_day' => 10],
            ['description' => 'Condomínio', 'category' => 'Apto 54 - 9 de Março', 'account' => 'BTG-ALK-PF', 'person' => null, 'due_day' => 10],
            ['description' => 'Lixo', 'category' => 'Apto 54 - 9 de Março', 'account' => 'NUBANK-ALK-PF', 'person' => null, 'due_day' => 11],
            ['description' => 'Luz', 'category' => 'Apto 54 - 9 de Março', 'account' => 'NUBANK-ALK-PF', 'person' => null, 'due_day' => 16],
            ['description' => 'Aluguel', 'category' => 'Apto 54 - 9 de Março', 'account' => 'BTG-ALK-PF', 'person' => null, 'due_day' => 15, 'default_amount' => 1700.00],
            ['description' => 'NET - CLARO (Internet)', 'category' => 'Apto 54 - 9 de Março', 'account' => 'BB-ALK', 'person' => null, 'due_day' => 20],
            ['description' => 'Faculdade UNASP EAD', 'category' => 'Graci', 'account' => 'BB-GRK', 'person' => 'Graci', 'due_day' => 10],
            ['description' => 'Pgmto - Compra - Sheila', 'category' => 'Graci', 'account' => 'BB-ALK', 'person' => null, 'due_day' => 10],
            ['description' => 'Conta TIM', 'category' => 'Graci', 'account' => 'BB-ALK', 'person' => null, 'due_day' => 10],
            ['description' => 'Financiamento SPIN', 'category' => 'Carro - SPIN', 'account' => 'SANTANDER', 'person' => null, 'due_day' => 11, 'installment_start' => 5, 'installment_total' => 48],
            ['description' => 'Luz', 'category' => 'Casa da Praia - Floripa', 'account' => 'BTG-ALK-PF', 'person' => null, 'due_day' => 10],
            ['description' => 'Água', 'category' => 'Casa da Praia - Floripa', 'account' => 'BTG-ALK-PF', 'person' => null, 'due_day' => 6],
            ['description' => 'Contabilidade Neiva', 'category' => 'ALKBYTE', 'account' => 'BTG-ALK-PF', 'person' => null, 'due_day' => 5, 'installment_start' => 4, 'installment_total' => 12],
            ['description' => 'Imposto Simples Nacional', 'category' => 'ALKBYTE', 'account' => 'NUBANK-ALK-PJ', 'person' => null, 'due_day' => 19, 'installment_start' => 2, 'installment_total' => 12],
            ['description' => 'INSS e IRRF', 'category' => 'ALKBYTE', 'account' => 'NUBANK-ALK-PJ', 'person' => null, 'due_day' => 19, 'installment_start' => 2, 'installment_total' => 12],
            ['description' => 'Conta TIM', 'category' => 'Alessandro', 'account' => 'BB-ALK', 'person' => 'Alessandro', 'due_day' => 7],
            ['description' => 'Imposto de Renda', 'category' => 'Alessandro', 'account' => 'BB-ALK', 'person' => 'Alessandro', 'due_day' => 30, 'installment_start' => 4, 'installment_total' => 8],
            ['description' => 'Luz', 'category' => 'Casa de Bom Retiro', 'account' => 'BB-GRK', 'person' => null, 'due_day' => 16],
            ['description' => 'Água', 'category' => 'Casa de Bom Retiro', 'account' => 'BTG-ALK-PF', 'person' => null, 'due_day' => 21],
            ['description' => 'Internet', 'category' => 'Casa de Bom Retiro', 'account' => 'BTG-ALK-PF', 'person' => null, 'due_day' => 10, 'installment_start' => 5, 'installment_total' => 12],
            ['description' => 'IPTU', 'category' => 'Casa de Bom Retiro', 'account' => null, 'person' => null, 'due_day' => 29, 'installment_start' => 1, 'installment_total' => 3],
            ['description' => 'Colchão Novo', 'category' => 'Casa de Bom Retiro', 'account' => 'SANTANDER', 'person' => null, 'due_day' => 25, 'installment_start' => 1, 'installment_total' => 10],
        ];

        foreach ($bills as $bill) {
            RecurringBill::firstOrCreate(
                [
                    'description' => $bill['description'],
                    'category_id' => Category::where('name', $bill['category'])->where('type', 'expense')->value('id'),
                ],
                [
                    'account_id' => $bill['account'] ? Account::where('name', $bill['account'])->value('id') : null,
                    'person_id' => $bill['person'] ? Person::where('name', $bill['person'])->value('id') : null,
                    'default_amount' => $bill['default_amount'] ?? null,
                    'due_day' => $bill['due_day'],
                    'installment_start' => $bill['installment_start'] ?? null,
                    'installment_total' => $bill['installment_total'] ?? null,
                    'start_date' => '2026-01-01',
                    'active' => true,
                ],
            );
        }
    }
}
