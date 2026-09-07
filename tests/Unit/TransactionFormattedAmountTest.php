<?php

namespace Tests\Unit;

use App\Models\Account;
use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionFormattedAmountTest extends TestCase
{
    use RefreshDatabase;

    public function test_expense_amount_is_formatted_as_negative(): void
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);
        $transaction = Transaction::create([
            'type' => 'expense', 'account_id' => $account->id, 'description' => 'Aluguel',
            'competency_date' => now(), 'amount' => 1700,
        ]);

        $this->assertSame('-1.700,00', $transaction->formattedAmount());
        $this->assertSame('text-red-700', $transaction->amountColorClass());
    }

    public function test_income_amount_is_formatted_as_positive(): void
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);
        $transaction = Transaction::create([
            'type' => 'income', 'account_id' => $account->id, 'description' => 'Salário',
            'competency_date' => now(), 'amount' => 5725.01,
        ]);

        $this->assertSame('5.725,01', $transaction->formattedAmount());
        $this->assertSame('text-green-700', $transaction->amountColorClass());
    }
}
