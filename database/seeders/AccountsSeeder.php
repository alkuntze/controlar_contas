<?php

namespace Database\Seeders;

use App\Models\Account;
use Illuminate\Database\Seeder;

class AccountsSeeder extends Seeder
{
    /**
     * Carteiras da planilha "Controle de contas", com os nomes já padronizados
     * pelo usuário no sistema (ex.: NUBANK-ALK-PF, BTG-ALK-PF).
     */
    public function run(): void
    {
        $accounts = [
            ['name' => 'BB-ALK', 'type' => 'checking', 'institution' => 'Banco do Brasil'],
            ['name' => 'BB-GRK', 'type' => 'checking', 'institution' => 'Banco do Brasil'],
            ['name' => 'SANTANDER', 'type' => 'checking', 'institution' => 'Banco Santander'],
            ['name' => 'NUBANK-ALK-PJ', 'type' => 'checking', 'institution' => 'Nubank'],
            ['name' => 'NUBANK-ALK-PF', 'type' => 'checking', 'institution' => 'Nubank'],
            ['name' => 'NUBANK-GRK-PF', 'type' => 'checking', 'institution' => 'Nubank'],
            ['name' => 'CEF-ALK-PF', 'type' => 'checking', 'institution' => 'Caixa Econômica Federal'],
            ['name' => 'BTG-ALK-PF', 'type' => 'checking', 'institution' => 'Banco BTG'],
            ['name' => 'VR-ALIMENTACAO', 'type' => 'meal_voucher', 'institution' => 'VR'],
            ['name' => 'VR-DIGISYSTEM', 'type' => 'meal_voucher', 'institution' => 'VR'],
            ['name' => 'ALELO', 'type' => 'meal_voucher', 'institution' => 'Alelo'],
            ['name' => 'DINHEIRO', 'type' => 'cash', 'institution' => null],
            ['name' => 'POUPANCA-NUBANK', 'type' => 'savings', 'institution' => 'Nubank'],
            ['name' => 'POUPANCA-BB-ALK', 'type' => 'savings', 'institution' => 'Banco do Brasil'],
            ['name' => 'CARTAO-CREDITO-BB-ALK', 'type' => 'credit_card', 'institution' => 'Banco do Brasil'],
        ];

        foreach ($accounts as $account) {
            Account::firstOrCreate(
                ['name' => $account['name']],
                ['type' => $account['type'], 'institution' => $account['institution'], 'active' => true],
            );
        }
    }
}
