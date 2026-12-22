<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\RecurringBill;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Painel: resumo do mês de competência (?competencia=2026-12).
 * Administrador vê o sistema todo; os demais, só os lançamentos da pessoa vinculada.
 * Saldo por conta, Carteiras, gastos por pessoa e contagens do sistema só vão para o
 * Administrador (nem chegam ao navegador dos outros).
 */
class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $admin = $user->hasRole('Administrador');
        $restrito = ! $admin;
        $pessoa = $admin ? null : $user->person_id;

        // Usuário comum vê só a pessoa vinculada. Sem pessoa vinculada, não vê nada
        // (where('person_id', null) viraria "IS NULL" e mostraria os lançamentos sem pessoa).
        $escopo = fn ($q) => $q->when($restrito, fn ($q) => $pessoa ? $q->where('person_id', $pessoa) : $q->whereRaw('1 = 0'));

        $competencia = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $request->query('competencia'))
            ? (string) $request->query('competencia')
            : now()->format('Y-m');

        $mes = Carbon::createFromFormat('Y-m', $competencia)->startOfMonth();
        $inicio = $mes->copy()->startOfMonth();
        $fim = $mes->copy()->endOfMonth();

        $doMes = Transaction::whereBetween('competency_date', [$inicio, $fim])
            ->tap($escopo)
            ->with(['category', 'person'])
            ->get();

        $saidasDoMes = $doMes->where('type', 'expense');

        $entradas = (float) $doMes->where('type', 'income')->sum('amount');
        // Saídas: só o que já foi pago. O que está lançado e ainda não pago é a "Previsão de saídas".
        $saidas = (float) $saidasDoMes->whereNotNull('paid_at')->sum('amount');
        $previsao = (float) $saidasDoMes->whereNull('paid_at')->sum('amount');

        $somaCategoria = fn (string $nome) => (float) $saidasDoMes
            ->filter(fn (Transaction $t) => $t->category?->name === $nome)->sum('amount');

        $aVencer = Transaction::whereNull('paid_at')
            ->whereNotNull('due_date')
            ->tap($escopo)
            ->with('account')
            ->orderBy('due_date')
            ->get();

        $props = [
            'competencia' => $competencia,
            'mesAtual' => now()->format('Y-m'),
            'administrador' => $admin,
            // Usuário comum sem pessoa vinculada não tem dados para ver.
            'vinculado' => $admin || $pessoa !== null,
            'kpis' => [
                'entradas' => round($entradas, 2),
                'saidas' => round($saidas, 2),
                'saldo' => round($entradas - $saidas, 2),
                'previsao' => round($previsao, 2),
                'saldoPrevisto' => round($entradas - $saidas - $previsao, 2),
                'dizimo' => round($somaCategoria('Dízimo'), 2),
                'oferta' => round($somaCategoria('Oferta'), 2),
            ],
            'vencimentos' => [
                'atrasadas' => $this->vencimentos($aVencer->filter(fn (Transaction $t) => $t->due_date->isPast() && ! $t->due_date->isToday())),
                'hoje' => $this->vencimentos($aVencer->filter(fn (Transaction $t) => $t->due_date->isToday())),
                'proximos' => $this->vencimentos($aVencer->filter(fn (Transaction $t) => $t->due_date->isFuture() && $t->due_date->lte(now()->addDays(30)))),
            ],
            'tendencia' => $this->tendencia($escopo, $mes),
            'porCategoria' => $this->somarPor($saidasDoMes, fn (Transaction $t) => $t->category?->name ?? 'Sem categoria'),
            'recorrentesPendentes' => RecurringBill::where('active', true)
                ->tap($escopo)
                ->whereDoesntHave('transactions', fn ($q) => $q->whereBetween('competency_date', [$inicio, $fim]))
                ->with('category')
                ->orderBy('due_day')
                ->get()
                ->map(fn (RecurringBill $conta) => [
                    'id' => $conta->id,
                    'description' => $conta->description,
                    'category_name' => $conta->category?->name,
                    'due_day' => $conta->due_day,
                    'default_amount' => $conta->default_amount !== null ? (float) $conta->default_amount : null,
                ]),
        ];

        if ($admin) {
            $carteiras = $this->carteiras($doMes);

            $props['kpis']['saldoTotal'] = round($carteiras->sum('saldoHistorico'), 2);
            $props['carteiras'] = $carteiras->map(fn (array $c) => collect($c)->except('saldoHistorico')->all())->values();
            // Linha Total: as KPIs do topo, não a soma das colunas (que incluem as movimentações
            // entre contas e as contariam em dobro).
            $props['carteirasTotal'] = [
                'entradas' => round($entradas, 2),
                'saidas' => round($saidas, 2),
                'saldo' => round($entradas - $saidas, 2),
            ];
            $props['saldoPorConta'] = $carteiras->map(fn (array $c) => ['nome' => $c['nome'], 'valor' => $c['saldoHistorico']])->values();
            $props['porPessoa'] = $this->somarPor($saidasDoMes, fn (Transaction $t) => $t->person?->name ?? 'Sem pessoa');
            $props['sistema'] = [
                'usuarios' => User::count(),
                'papeis' => Role::count(),
                'permissoes' => Permission::count(),
            ];
        }

        return Inertia::render('dashboard', $props);
    }

    /**
     * Contas ativas com Entradas/Saídas/Saldo do mês (incluindo as movimentações recebidas
     * e enviadas por cada conta, senão o valor "some" da carteira) e o saldo histórico
     * acumulado (para o gráfico "Saldo por conta" e o "Saldo total em contas").
     *
     * @param  Collection<int, Transaction>  $doMes
     * @return Collection<int, array{nome: string, entradas: float, saidas: float, saldo: float, saldoHistorico: float}>
     */
    private function carteiras(Collection $doMes): Collection
    {
        $porConta = fn (Collection $itens, string $campo = 'account_id') => $itens->groupBy($campo)->map(fn ($g) => (float) $g->sum('amount'));

        $entradas = $porConta($doMes->where('type', 'income'));
        $saidas = $porConta($doMes->where('type', 'expense')->whereNotNull('paid_at'));
        $enviadas = $porConta($doMes->where('type', 'transfer'));
        $recebidas = $porConta($doMes->where('type', 'transfer'), 'destination_account_id');

        return Account::where('active', true)
            ->withSum(['transactions as income_sum' => fn ($q) => $q->where('type', 'income')], 'amount')
            ->withSum(['transactions as expense_sum' => fn ($q) => $q->where('type', 'expense')], 'amount')
            ->withSum(['transactions as transfer_out_sum' => fn ($q) => $q->where('type', 'transfer')], 'amount')
            ->withSum(['incomingTransfers as transfer_in_sum' => fn ($q) => $q->where('type', 'transfer')], 'amount')
            ->orderBy('name')
            ->get()
            ->map(function (Account $conta) use ($entradas, $saidas, $enviadas, $recebidas) {
                $entrou = (float) ($entradas[$conta->id] ?? 0) + (float) ($recebidas[$conta->id] ?? 0);
                $saiu = (float) ($saidas[$conta->id] ?? 0) + (float) ($enviadas[$conta->id] ?? 0);

                return [
                    'nome' => $conta->name,
                    'entradas' => round($entrou, 2),
                    'saidas' => round($saiu, 2),
                    'saldo' => round($entrou - $saiu, 2),
                    'saldoHistorico' => round(
                        (float) $conta->income_sum - (float) $conta->expense_sum
                        + (float) $conta->transfer_in_sum - (float) $conta->transfer_out_sum,
                        2,
                    ),
                ];
            });
    }

    /** Entradas e saídas (todas as saídas, pagas ou não) dos 6 meses até o mês escolhido. */
    private function tendencia(\Closure $escopo, Carbon $mes): array
    {
        $lancamentos = Transaction::whereBetween('competency_date', [$mes->copy()->subMonths(5)->startOfMonth(), $mes->copy()->endOfMonth()])
            ->tap($escopo)
            ->get(['type', 'competency_date', 'amount']);

        return collect(range(5, 0))->map(function (int $atras) use ($lancamentos, $mes) {
            $m = $mes->copy()->subMonths($atras)->startOfMonth();
            $doMes = $lancamentos->filter(fn (Transaction $t) => $t->competency_date->isSameMonth($m));

            return [
                'mes' => ucfirst($m->translatedFormat('M/y')),
                'entradas' => round((float) $doMes->where('type', 'income')->sum('amount'), 2),
                'saidas' => round((float) $doMes->where('type', 'expense')->sum('amount'), 2),
            ];
        })->all();
    }

    /**
     * @param  Collection<int, Transaction>  $itens
     * @return list<array{nome: string, valor: float}>
     */
    private function somarPor(Collection $itens, callable $chave): array
    {
        return $itens->groupBy($chave)
            ->map(fn ($g, $nome) => ['nome' => (string) $nome, 'valor' => round((float) $g->sum('amount'), 2)])
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, Transaction>  $itens
     * @return list<array<string, mixed>>
     */
    private function vencimentos(Collection $itens): array
    {
        return $itens->map(fn (Transaction $t) => [
            'id' => $t->id,
            'description' => $t->description,
            'account_name' => $t->account?->name,
            'due_date' => $t->due_date->format('Y-m-d'),
            'type' => $t->type,
            'amount' => (float) $t->amount,
        ])->values()->all();
    }
}
