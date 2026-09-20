<?php

namespace Tests\Unit;

use App\Models\Account;
use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionStatusTest extends TestCase
{
    use RefreshDatabase;

    private function makeTransaction(array $overrides = []): Transaction
    {
        $account = Account::create(['name' => 'BB-ALK', 'type' => 'checking']);

        return Transaction::create(array_merge([
            'type' => 'expense',
            'account_id' => $account->id,
            'description' => 'Teste',
            'competency_date' => now(),
            'amount' => 100,
        ], $overrides));
    }

    public function test_transaction_with_paid_at_is_paid(): void
    {
        $transaction = $this->makeTransaction(['paid_at' => now()]);

        $this->assertSame(Transaction::STATUS_PAID, $transaction->status());
        $this->assertSame('Pago', $transaction->statusLabel());
        $this->assertSame('bg-green-100 text-green-800', $transaction->statusBadgeClass());
    }

    public function test_unpaid_transaction_with_past_due_date_is_overdue(): void
    {
        $transaction = $this->makeTransaction(['due_date' => now()->subDay()]);

        $this->assertSame(Transaction::STATUS_OVERDUE, $transaction->status());
        $this->assertSame('Atrasado', $transaction->statusLabel());
        $this->assertSame('bg-red-100 text-red-800', $transaction->statusBadgeClass());
    }

    public function test_unpaid_transaction_due_today_is_pending_not_overdue(): void
    {
        $transaction = $this->makeTransaction(['due_date' => now()]);

        $this->assertSame(Transaction::STATUS_PENDING, $transaction->status());
    }

    public function test_unpaid_transaction_with_future_or_no_due_date_is_pending(): void
    {
        $withFutureDate = $this->makeTransaction(['due_date' => now()->addDay()]);
        $withoutDueDate = $this->makeTransaction();

        $this->assertSame(Transaction::STATUS_PENDING, $withFutureDate->status());
        $this->assertSame(Transaction::STATUS_PENDING, $withoutDueDate->status());
        $this->assertSame('Pendente', $withoutDueDate->statusLabel());
        $this->assertSame('bg-gray-100 text-gray-700', $withoutDueDate->statusBadgeClass());
    }

    public function test_paid_income_transaction_has_its_own_received_status(): void
    {
        $transaction = $this->makeTransaction(['type' => 'income', 'paid_at' => now()]);

        $this->assertSame(Transaction::STATUS_RECEIVED, $transaction->status());
        $this->assertSame('Recebido', $transaction->statusLabel());
        $this->assertSame('bg-green-100 text-green-800', $transaction->statusBadgeClass());
    }

    public function test_pending_income_transaction_keeps_pendente_label(): void
    {
        $transaction = $this->makeTransaction(['type' => 'income']);

        $this->assertSame('Pendente', $transaction->statusLabel());
    }
}
