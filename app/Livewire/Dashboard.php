<?php

namespace App\Livewire;

use App\Models\Account;
use App\Models\RecurringBill;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

#[Layout('components.layouts.app', ['breadcrumbs' => [['label' => 'Dashboard']]])]
class Dashboard extends Component
{
    public string $competency = '';

    public function mount(): void
    {
        $this->competency = now()->format('Y-m');
    }

    public function render()
    {
        /** @var User $user */
        $user = Auth::user();
        $isAdmin = $user->hasRole('Administrador');
        $personId = $isAdmin ? null : $user->person_id;
        $scoped = ! $isAdmin;
        $hasScope = ! $scoped || $personId !== null;

        $referenceMonth = Carbon::createFromFormat('Y-m', $this->competency)->startOfMonth();
        $monthStart = $referenceMonth->copy()->startOfMonth();
        $monthEnd = $referenceMonth->copy()->endOfMonth();

        $currentMonthTransactions = Transaction::whereBetween('competency_date', [$monthStart, $monthEnd])
            ->when($scoped, fn ($q) => $q->where('person_id', $personId))
            ->with(['category', 'person'])
            ->get();

        $income = (float) $currentMonthTransactions->where('type', 'income')->sum('amount');

        // Saídas do mês: só o que já foi de fato pago (paid_at preenchido).
        // O que ainda está pendente/atrasado entra em "Previsão de saídas", não aqui.
        $expense = (float) $currentMonthTransactions
            ->where('type', 'expense')
            ->whereNotNull('paid_at')
            ->sum('amount');

        $tithe = (float) $currentMonthTransactions
            ->where('type', 'expense')
            ->filter(fn (Transaction $t) => $t->category?->name === 'Dízimo')
            ->sum('amount');

        $offering = (float) $currentMonthTransactions
            ->where('type', 'expense')
            ->filter(fn (Transaction $t) => $t->category?->name === 'Oferta')
            ->sum('amount');

        $dueTransactions = Transaction::whereNull('paid_at')
            ->whereNotNull('due_date')
            ->when($scoped, fn ($q) => $q->where('person_id', $personId))
            ->with(['account', 'category'])
            ->orderBy('due_date')
            ->get();

        $data = [
            'isAdmin' => $isAdmin,
            'hasScope' => $hasScope,
            'competency' => $this->competency,
            'income' => $income,
            'expense' => $expense,
            'balance' => $income - $expense,
            'tithe' => $tithe,
            'offering' => $offering,
            'overdue' => $dueTransactions->filter(fn (Transaction $t) => $t->due_date->isPast() && ! $t->due_date->isToday())->values(),
            'dueToday' => $dueTransactions->filter(fn (Transaction $t) => $t->due_date->isToday())->values(),
            'dueFuture' => $dueTransactions->filter(fn (Transaction $t) => $t->due_date->isFuture() && $t->due_date->lte(now()->addDays(30)))->values(),
            'expensesByCategory' => $currentMonthTransactions
                ->where('type', 'expense')
                ->groupBy(fn (Transaction $t) => $t->category?->name ?? 'Sem categoria')
                ->map(fn ($group) => (float) $group->sum('amount')),
            'monthlyTrend' => $this->monthlyTrend($scoped, $personId, $referenceMonth),
            'pendingRecurringBills' => RecurringBill::where('active', true)
                ->when($scoped, fn ($q) => $q->where('person_id', $personId))
                ->whereDoesntHave('transactions', fn ($q) => $q->whereBetween('competency_date', [$monthStart, $monthEnd]))
                ->with('category')
                ->orderBy('due_day')
                ->get(),
        ];

        // "Previsão de saídas": lançamentos de saída deste mês com status Pendente
        // ou Atrasado (ou seja, já lançados mas ainda sem paid_at) — dinheiro que
        // ainda vai sair da conta antes do fim do mês.
        $data['projectedExpense'] = (float) $currentMonthTransactions
            ->where('type', 'expense')
            ->whereNull('paid_at')
            ->sum('amount');
        $data['projectedBalance'] = $data['balance'] - $data['projectedExpense'];

        // Dados agregados de todo o sistema (saldo por conta, saldo total, comparativo entre pessoas)
        // são sensíveis e ficam restritos ao Administrador.
        if ($isAdmin) {
            $monthlyIncomeByAccount = $currentMonthTransactions
                ->where('type', 'income')
                ->groupBy('account_id')
                ->map(fn ($group) => (float) $group->sum('amount'));

            $monthlyExpenseByAccount = $currentMonthTransactions
                ->where('type', 'expense')
                ->whereNotNull('paid_at')
                ->groupBy('account_id')
                ->map(fn ($group) => (float) $group->sum('amount'));

            // Movimentações do mês: entram na Entradas/Saídas de cada CONTA (senão o
            // valor "desaparece" da carteira que recebeu/enviou), mas não nos totais
            // globais de Entradas/Saídas do sistema (esses continuam só income/expense,
            // calculados acima em $income/$expense) — transferência não é receita nem
            // despesa real, só redistribui dinheiro entre contas.
            $monthlyTransferOutByAccount = $currentMonthTransactions
                ->where('type', 'transfer')
                ->groupBy('account_id')
                ->map(fn ($group) => (float) $group->sum('amount'));

            $monthlyTransferInByAccount = $currentMonthTransactions
                ->where('type', 'transfer')
                ->groupBy('destination_account_id')
                ->map(fn ($group) => (float) $group->sum('amount'));

            $accounts = Account::where('active', true)
                ->withSum(['transactions as income_sum' => fn ($q) => $q->where('type', 'income')], 'amount')
                ->withSum(['transactions as expense_sum' => fn ($q) => $q->where('type', 'expense')], 'amount')
                ->withSum(['transactions as transfer_out_sum' => fn ($q) => $q->where('type', 'transfer')], 'amount')
                ->withSum(['incomingTransfers as transfer_in_sum' => fn ($q) => $q->where('type', 'transfer')], 'amount')
                ->orderBy('name')
                ->get()
                ->map(function ($account) use ($monthlyIncomeByAccount, $monthlyExpenseByAccount, $monthlyTransferInByAccount, $monthlyTransferOutByAccount) {
                    $monthlyIncome = (float) ($monthlyIncomeByAccount[$account->id] ?? 0)
                        + (float) ($monthlyTransferInByAccount[$account->id] ?? 0);
                    $monthlyExpense = (float) ($monthlyExpenseByAccount[$account->id] ?? 0)
                        + (float) ($monthlyTransferOutByAccount[$account->id] ?? 0);

                    return [
                        'name' => $account->name,
                        // Saldo histórico: Entradas - Saídas + movimentações recebidas - movimentações enviadas.
                        'balance' => (float) ($account->income_sum ?? 0) - (float) ($account->expense_sum ?? 0)
                            + (float) ($account->transfer_in_sum ?? 0) - (float) ($account->transfer_out_sum ?? 0),
                        // Entradas/Saídas da tabela "Carteiras": já incluem movimentações
                        // recebidas/enviadas por ESSA conta no mês (ver comentário acima).
                        'monthlyIncome' => $monthlyIncome,
                        'monthlyExpense' => $monthlyExpense,
                        // Saldo da tabela "Carteiras" (título diz "do mês"): Entradas - Saídas
                        // do mês selecionado, diferente do saldo histórico acumulado ("balance",
                        // usado só no gráfico "Saldo por conta" e no card "Saldo total em contas").
                        'monthlyBalance' => $monthlyIncome - $monthlyExpense,
                    ];
                });

            $data['accountBalances'] = $accounts;
            $data['totalBalance'] = $accounts->sum('balance');
            $data['expensesByPerson'] = $currentMonthTransactions
                ->where('type', 'expense')
                ->groupBy(fn (Transaction $t) => $t->person?->name ?? 'Sem pessoa')
                ->map(fn ($group) => (float) $group->sum('amount'));
            $data['usersCount'] = User::count();
            $data['rolesCount'] = Role::count();
            $data['permissionsCount'] = Permission::count();
        }

        return view('livewire.dashboard', $data);
    }

    private function monthlyTrend(bool $scoped, ?int $personId, Carbon $referenceMonth): array
    {
        $start = $referenceMonth->copy()->subMonths(5)->startOfMonth();
        $transactions = Transaction::whereBetween('competency_date', [$start, $referenceMonth->copy()->endOfMonth()])
            ->when($scoped, fn ($q) => $q->where('person_id', $personId))
            ->get();

        $months = collect(range(0, 5))->map(fn ($i) => $referenceMonth->copy()->subMonths(5 - $i)->startOfMonth());

        return $months->map(function (Carbon $month) use ($transactions) {
            $inMonth = $transactions->filter(fn (Transaction $t) => $t->competency_date->isSameMonth($month));

            return [
                'label' => ucfirst($month->translatedFormat('M/y')),
                'income' => (float) $inMonth->where('type', 'income')->sum('amount'),
                'expense' => (float) $inMonth->where('type', 'expense')->sum('amount'),
            ];
        })->all();
    }
}
