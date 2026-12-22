<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Filtros, ordenação e agrupamento da lista de Lançamentos, lidos da URL.
 * Usado pela listagem e pelas exportações em PDF/Excel, para que o arquivo saia
 * exatamente com o que está na tela.
 */
class FiltroLancamentos
{
    /** Competência "todos os meses" (a falta do parâmetro significa o mês atual). */
    public const TODAS = 'todas';

    public const ORDENAVEIS = [
        'competency_date', 'due_date', 'paid_at', 'type', 'description',
        'person', 'account', 'category', 'amount', 'status',
    ];

    public const TIPOS = ['income', 'expense', 'transfer'];

    /** @var array<string, string> */
    public readonly array $valores;

    public function __construct(Request $request)
    {
        $texto = fn (string $campo) => trim((string) $request->query($campo, ''));
        $id = fn (string $campo) => ctype_digit($texto($campo)) ? $texto($campo) : '';
        $data = fn (string $campo) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $texto($campo)) ? $texto($campo) : '';

        $competencia = $texto('competencia');

        $this->valores = [
            'competencia' => $competencia === self::TODAS || preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $competencia)
                ? $competencia
                : now()->format('Y-m'),
            'tipo' => in_array($texto('tipo'), self::TIPOS, true) ? $texto('tipo') : '',
            'status' => array_key_exists($texto('status'), Transaction::STATUS_LABELS) ? $texto('status') : '',
            'pessoa' => $id('pessoa'),
            'conta' => $id('conta'),
            'categoria' => $id('categoria'),
            'venc_de' => $data('venc_de'),
            'venc_ate' => $data('venc_ate'),
            'agrupar' => $texto('agrupar') === '1' ? '1' : '',
            'ordem' => in_array($texto('ordem'), self::ORDENAVEIS, true) ? $texto('ordem') : '',
            'direcao' => $texto('direcao') === 'desc' ? 'desc' : 'asc',
        ];
    }

    public function agrupado(): bool
    {
        return $this->valores['agrupar'] === '1';
    }

    /** Consulta já filtrada e ordenada, com as relações da listagem. */
    public function consulta(): Builder
    {
        $query = Transaction::query()->with(['person', 'account', 'destinationAccount', 'category']);

        $this->filtrar($query);
        $this->ordenar($query);

        return $query;
    }

    /**
     * Entradas, Saídas (só o que já foi pago), Previsão de saídas (lançado e ainda não pago) e Saldo.
     * Movimentações entre contas não entram em nenhum.
     *
     * @return array{entradas: float, saidas: float, previsao: float, saldo: float}
     */
    public function totais(): array
    {
        $base = Transaction::query();
        $this->filtrar($base);

        $entradas = (float) (clone $base)->where('type', 'income')->sum('amount');
        $saidas = (float) (clone $base)->where('type', 'expense')->whereNotNull('paid_at')->sum('amount');
        $previsao = (float) (clone $base)->where('type', 'expense')->whereNull('paid_at')->sum('amount');

        return [
            'entradas' => round($entradas, 2),
            'saidas' => round($saidas, 2),
            'previsao' => round($previsao, 2),
            'saldo' => round($entradas - $saidas, 2),
        ];
    }

    /**
     * Lançamentos agrupados por categoria (em memória, sem paginar, para cada categoria
     * aparecer inteira com o total logo abaixo). "Sem categoria" fica por último.
     *
     * @param  Collection<int, Transaction>  $lancamentos
     * @return Collection<int, array{category: ?Category, transactions: Collection<int, Transaction>, total: float}>
     */
    public static function agrupar(Collection $lancamentos): Collection
    {
        return $lancamentos
            ->groupBy(fn (Transaction $t) => $t->category_id ?? 0)
            ->map(fn (Collection $itens) => [
                'category' => $itens->first()->category,
                'transactions' => $itens,
                'total' => (float) $itens->sum(fn (Transaction $t) => match ($t->type) {
                    'expense' => -$t->amount,
                    'income' => $t->amount,
                    default => 0,
                }),
            ])
            ->sortBy(fn (array $grupo) => $grupo['category']?->name ?? 'zzzzz')
            ->values();
    }

    /** "Dezembro de 2026" ou "Todos os períodos" (título do PDF). */
    public function periodo(): string
    {
        if ($this->valores['competencia'] === self::TODAS) {
            return 'Todos os períodos';
        }

        return ucfirst(Carbon::createFromFormat('Y-m', $this->valores['competencia'])->translatedFormat('F \d\e Y'));
    }

    /** Nome do arquivo exportado: lancamentos-2026-12.pdf / lancamentos-todos.xlsx. */
    public function arquivo(string $extensao): string
    {
        $competencia = $this->valores['competencia'] === self::TODAS ? 'todos' : $this->valores['competencia'];

        return "lancamentos-{$competencia}.{$extensao}";
    }

    private function filtrar(Builder $query): void
    {
        $f = $this->valores;

        if ($f['competencia'] !== self::TODAS) {
            $mes = Carbon::createFromFormat('Y-m', $f['competencia']);
            $query->whereBetween('competency_date', [$mes->copy()->startOfMonth(), $mes->copy()->endOfMonth()]);
        }

        $query
            ->when($f['tipo'] !== '', fn ($q) => $q->where('type', $f['tipo']))
            ->when($f['pessoa'] !== '', fn ($q) => $q->where('person_id', (int) $f['pessoa']))
            ->when($f['conta'] !== '', fn ($q) => $q->where('account_id', (int) $f['conta']))
            ->when($f['categoria'] !== '', fn ($q) => $q->where('category_id', (int) $f['categoria']))
            ->when($f['venc_de'] !== '', fn ($q) => $q->whereDate('due_date', '>=', $f['venc_de']))
            ->when($f['venc_ate'] !== '', fn ($q) => $q->whereDate('due_date', '<=', $f['venc_ate']));

        $hoje = now()->toDateString();

        match ($f['status']) {
            Transaction::STATUS_PAID => $query->whereNotNull('paid_at')->where('type', 'expense'),
            Transaction::STATUS_RECEIVED => $query->whereNotNull('paid_at')->where('type', 'income'),
            Transaction::STATUS_OVERDUE => $query->whereNull('paid_at')->whereNotNull('due_date')->whereDate('due_date', '<', $hoje),
            Transaction::STATUS_PENDING => $query->whereNull('paid_at')
                ->where(fn (Builder $q) => $q->whereNull('due_date')->orWhereDate('due_date', '>=', $hoje)),
            Transaction::STATUS_TRANSFERRED => $query->where('type', 'transfer'),
            default => null,
        };
    }

    /**
     * Sem coluna escolhida: atrasados, depois pendentes, depois pagos; em cada grupo,
     * do vencimento mais antigo para o mais novo. Colunas de outra tabela usam LEFT JOIN
     * (relações 1:1, não duplicam linhas).
     */
    private function ordenar(Builder $query): void
    {
        $direcao = $this->valores['direcao'];

        match ($this->valores['ordem']) {
            '' => $query->orderByRaw(self::prioridadeStatus().' asc')->orderBy('due_date'),
            'person' => $query->leftJoin('people', 'people.id', '=', 'transactions.person_id')
                ->orderBy('people.name', $direcao)->select('transactions.*'),
            'account' => $query->leftJoin('accounts', 'accounts.id', '=', 'transactions.account_id')
                ->orderBy('accounts.name', $direcao)->select('transactions.*'),
            'category' => $query->leftJoin('categories', 'categories.id', '=', 'transactions.category_id')
                ->orderBy('categories.name', $direcao)->select('transactions.*'),
            'status' => $query->orderByRaw(self::prioridadeStatus().' '.$direcao),
            default => $query->orderBy('transactions.'.$this->valores['ordem'], $direcao),
        };

        $query->orderBy('transactions.id');
    }

    private static function prioridadeStatus(): string
    {
        return 'case
            when transactions.paid_at is not null then 2
            when transactions.due_date is not null and transactions.due_date < current_date then 0
            else 1
        end';
    }
}
