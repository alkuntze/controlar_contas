<?php

namespace App\Http\Controllers;

use App\Http\Requests\LaunchRecurringBillRequest;
use App\Http\Requests\RecurringBillRequest;
use App\Models\Account;
use App\Models\Category;
use App\Models\Person;
use App\Models\RecurringBill;
use App\Models\Transaction;
use App\Support\Audit;
use App\Support\Money;
use App\Support\Paginacao;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class RecurringBillController extends Controller
{
    /** Colunas que a listagem deixa ordenar. */
    private const ORDENAVEIS = ['description', 'due_day', 'default_amount', 'active'];

    public function index(Request $request): Response
    {
        $id = fn (string $campo) => ctype_digit((string) $request->query($campo)) ? (string) $request->query($campo) : '';

        $filtros = [
            'busca' => trim((string) $request->query('busca', '')),
            'categoria' => $id('categoria'),
            'conta' => $id('conta'),
            'pessoa' => $id('pessoa'),
            'ativo' => in_array($request->query('ativo'), ['1', '0'], true) ? $request->query('ativo') : '',
            'agrupar' => $request->query('agrupar') === '1' ? '1' : '',
            'ordem' => in_array($request->query('ordem'), self::ORDENAVEIS, true) ? $request->query('ordem') : 'description',
            'direcao' => $request->query('direcao') === 'desc' ? 'desc' : 'asc',
        ];

        $consulta = RecurringBill::query()
            ->with(['category:id,name', 'account:id,name', 'person:id,name'])
            ->when($filtros['busca'] !== '', fn ($q) => $q->where('description', 'like', '%'.$filtros['busca'].'%'))
            ->when($filtros['categoria'] !== '', fn ($q) => $q->where('category_id', (int) $filtros['categoria']))
            ->when($filtros['conta'] !== '', fn ($q) => $q->where('account_id', (int) $filtros['conta']))
            ->when($filtros['pessoa'] !== '', fn ($q) => $q->where('person_id', (int) $filtros['pessoa']))
            ->when($filtros['ativo'] !== '', fn ($q) => $q->where('active', $filtros['ativo'] === '1'))
            ->orderBy($filtros['ordem'], $filtros['direcao'])
            ->orderBy('id');

        // Contas recorrentes que já têm lançamento na competência do mês atual.
        $lancadas = Transaction::whereNotNull('recurring_bill_id')
            ->whereBetween('competency_date', [now()->startOfMonth(), now()->endOfMonth()])
            ->pluck('recurring_bill_id')
            ->flip();

        $linha = fn (RecurringBill $conta) => $this->linha($conta, $lancadas->has($conta->id));

        return Inertia::render('recurring-bills/index', [
            'filtros' => $filtros,
            // Sem agrupar: lista paginada. Agrupada: todas, por categoria, com o total de cada uma.
            'contas' => $filtros['agrupar'] === '' ? $consulta->paginate(Paginacao::porPagina($request))
                ->onEachSide(1)
                ->withQueryString()
                ->through($linha) : null,
            'grupos' => $filtros['agrupar'] === '1' ? $this->agrupar($consulta, $linha) : null,
            'opcoes' => [
                'categorias' => $this->opcoes(Category::query()),
                'contas' => $this->opcoes(Account::query()),
                'pessoas' => $this->opcoes(Person::query()),
            ],
            'mes' => now()->translatedFormat('F \d\e Y'),
            'competencia' => now()->startOfMonth()->toDateString(),
        ]);
    }

    public function store(RecurringBillRequest $request): RedirectResponse
    {
        $recurringBill = RecurringBill::create($request->dados());

        Audit::created($recurringBill);

        return back()->with('sucesso', 'Conta recorrente criada com sucesso.');
    }

    public function update(RecurringBillRequest $request, RecurringBill $recurringBill): RedirectResponse
    {
        $original = $recurringBill->getOriginal();

        $recurringBill->update($request->dados());

        Audit::updated($recurringBill, $original);

        return back()->with('sucesso', 'Conta recorrente atualizada com sucesso.');
    }

    public function destroy(RecurringBill $recurringBill): RedirectResponse
    {
        Audit::deleted($recurringBill);

        $recurringBill->delete();

        return back()->with('sucesso', 'Conta recorrente excluída com sucesso.');
    }

    /**
     * "Lançar este mês": cria a saída vinculada à conta recorrente, com os dados que a pessoa
     * conferiu no modal (pré-preenchidos a partir da conta recorrente).
     */
    public function launch(LaunchRecurringBillRequest $request, RecurringBill $recurringBill): RedirectResponse
    {
        $dados = $request->validated();

        $transaction = Transaction::create([
            ...$dados,
            'type' => 'expense',
            'recurring_bill_id' => $recurringBill->id,
            'amount' => Money::parse($dados['amount']),
        ]);

        Audit::created($transaction);

        return back()->with('sucesso', 'Lançamento criado com sucesso.');
    }

    /** @return array<string, mixed> */
    private function linha(RecurringBill $conta, bool $lancada): array
    {
        return [
            'id' => $conta->id,
            'description' => $conta->description,
            'category_id' => $conta->category_id,
            'category_name' => $conta->category?->name,
            'account_id' => $conta->account_id,
            'account_name' => $conta->account?->name,
            'person_id' => $conta->person_id,
            'person_name' => $conta->person?->name,
            'default_amount' => $conta->default_amount !== null ? (float) $conta->default_amount : null,
            'due_day' => $conta->due_day,
            'installment_total' => $conta->installment_total,
            'installment_start' => $conta->installment_start,
            'start_date' => $conta->start_date?->toDateString(),
            'end_date' => $conta->end_date?->toDateString(),
            'active' => $conta->active,
            'lancada' => $lancada,
            // Vencimento deste mês, para pré-preencher o "Lançar este mês".
            'vencimento_mes' => $conta->dueDateFor(now())->toDateString(),
        ];
    }

    /** Todas as contas, agrupadas por categoria (em ordem alfabética, "Sem categoria" por último). */
    private function agrupar(Builder $consulta, callable $linha): Collection
    {
        return $consulta->get()
            ->groupBy(fn (RecurringBill $conta) => $conta->category_id ?? 0)
            ->map(fn (Collection $contas) => [
                'categoria' => $contas->first()->category?->name ?? 'Sem categoria',
                'itens' => $contas->map($linha)->values(),
                'total' => (float) $contas->sum('default_amount'),
            ])
            ->sortBy(fn (array $grupo) => $grupo['categoria'] === 'Sem categoria' ? "\u{FFFF}" : mb_strtolower($grupo['categoria']))
            ->values();
    }

    /** @return Collection<int, array{value: int, label: string}> */
    private function opcoes(Builder $consulta): Collection
    {
        return $consulta->orderBy('name')->get(['id', 'name'])
            ->map(fn ($m) => ['value' => $m->id, 'label' => $m->name]);
    }
}
