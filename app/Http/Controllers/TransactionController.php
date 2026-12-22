<?php

namespace App\Http\Controllers;

use App\Exports\TransactionsExport;
use App\Http\Requests\PayTransactionRequest;
use App\Http\Requests\TransactionRequest;
use App\Models\Account;
use App\Models\Category;
use App\Models\Person;
use App\Models\RecurringBill;
use App\Models\Transaction;
use App\Support\Audit;
use App\Support\Dizimo;
use App\Support\FiltroLancamentos;
use App\Support\Money;
use App\Support\Paginacao;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TransactionController extends Controller
{
    public function index(Request $request): Response
    {
        $filtro = new FiltroLancamentos($request);
        $consulta = $filtro->consulta();

        // As duas chaves vão sempre (uma delas null): numa recarga parcial, a que faltasse
        // ficaria com o valor antigo no navegador.
        $lista = [
            'lancamentos' => $filtro->agrupado() ? null : $consulta
                ->paginate(Paginacao::porPagina($request))
                ->onEachSide(1)
                ->withQueryString()
                ->through(fn (Transaction $t) => $this->linha($t)),
            'grupos' => $filtro->agrupado() ? FiltroLancamentos::agrupar($consulta->get())->map(fn (array $grupo) => [
                'categoria' => $grupo['category']?->name ?? 'Sem categoria',
                'total' => $grupo['total'],
                'itens' => $grupo['transactions']->map(fn (Transaction $t) => $this->linha($t))->values(),
            ]) : null,
        ];

        $opcao = fn ($modelo) => ['value' => $modelo->id, 'label' => $modelo->name];

        return Inertia::render('transactions/index', [
            ...$lista,
            'filtros' => $filtro->valores,
            'totais' => $filtro->totais(),
            'mesAtual' => now()->format('Y-m'),
            'opcoes' => [
                'pessoas' => Person::orderBy('name')->get(['id', 'name'])->map($opcao),
                'contas' => Account::orderBy('name')->get(['id', 'name'])->map($opcao),
                'categorias' => Category::orderBy('name')->get(['id', 'name'])->map($opcao),
            ],
            'dizimo' => fn () => Dizimo::tabela(),
            'editaPagos' => $request->user()->hasRole('Administrador'),
            'recorrente' => $this->recorrente($request),
        ]);
    }

    public function store(TransactionRequest $request): RedirectResponse
    {
        $dados = $request->dados();

        $transaction = Transaction::create([
            ...$dados,
            'recurring_bill_id' => $dados['type'] === 'transfer' ? null : $request->validated('recurring_bill_id'),
        ]);

        Audit::created($transaction);

        if ($dados['type'] === 'income') {
            $this->dizimoEOferta($request, $transaction);
        }

        return back()->with('sucesso', 'Lançamento criado com sucesso.');
    }

    public function update(TransactionRequest $request, Transaction $transaction): RedirectResponse
    {
        $this->podeEditar($request, $transaction);

        $original = $transaction->getOriginal();

        $transaction->update($request->dados());

        Audit::updated($transaction, $original);

        return back()->with('sucesso', 'Lançamento atualizado com sucesso.');
    }

    public function destroy(Transaction $transaction): RedirectResponse
    {
        Audit::deleted($transaction);

        $transaction->delete();

        return back()->with('sucesso', 'Lançamento excluído com sucesso.');
    }

    /** "Pagar": registra o pagamento de uma saída (valor, conta e data podem mudar). */
    public function pay(PayTransactionRequest $request, Transaction $transaction): RedirectResponse
    {
        abort_unless($transaction->type === Transaction::TYPE_EXPENSE, 403, 'Somente lançamentos de saída podem ser marcados como pagos.');

        $original = $transaction->getOriginal();

        $transaction->update([
            'amount' => Money::parse($request->validated('amount')),
            'paid_at' => $request->validated('paid_at'),
            'account_id' => $request->validated('account_id'),
        ]);

        Audit::updated($transaction, $original, 'Pagamento registrado para "'.$transaction->description.'".');

        return back()->with('sucesso', 'Pagamento registrado com sucesso.');
    }

    public function exportPdf(Request $request): StreamedResponse
    {
        $filtro = new FiltroLancamentos($request);
        $lancamentos = $filtro->consulta()->get();
        $totais = $filtro->totais();

        $pdf = Pdf::loadView('pdf.lancamentos', [
            'transactions' => $lancamentos,
            'groupedTransactions' => $filtro->agrupado() ? FiltroLancamentos::agrupar($lancamentos) : null,
            'income' => $totais['entradas'],
            'expense' => $totais['saidas'],
            'projectedExpense' => $totais['previsao'],
            'periodLabel' => $filtro->periodo(),
        ])->setPaper('a4', 'landscape');

        return response()->streamDownload(fn () => print $pdf->output(), $filtro->arquivo('pdf'), ['Content-Type' => 'application/pdf']);
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        $filtro = new FiltroLancamentos($request);
        $lancamentos = $filtro->consulta()->get();

        return Excel::download(
            new TransactionsExport($lancamentos, $filtro->agrupado() ? FiltroLancamentos::agrupar($lancamentos) : null),
            $filtro->arquivo('xlsx'),
        );
    }

    /** Lançamento pago só pode ser editado por um Administrador. */
    private function podeEditar(Request $request, Transaction $transaction): void
    {
        abort_if(
            $transaction->paid_at && ! $request->user()->hasRole('Administrador'),
            403,
            'Lançamentos pagos só podem ser editados por um Administrador.',
        );
    }

    /** Saídas de dízimo e oferta geradas a partir de uma entrada (mesma pessoa, conta e datas). */
    private function dizimoEOferta(TransactionRequest $request, Transaction $entrada): void
    {
        $percentuais = Dizimo::percentuais($entrada->person_id);
        $valor = (float) $entrada->amount;

        $gerar = function (string $tipo, float $quantia) use ($entrada): void {
            if ($quantia <= 0) {
                return;
            }

            $saida = Transaction::create([
                ...$entrada->only(['person_id', 'account_id', 'competency_date', 'due_date', 'paid_at']),
                'type' => Transaction::TYPE_EXPENSE,
                'category_id' => Category::where('name', $tipo)->value('id'),
                'description' => $tipo.' referente a '.$entrada->description,
                'amount' => $quantia,
            ]);

            Audit::created($saida, $tipo.' gerad'.($tipo === 'Dízimo' ? 'o' : 'a').' automaticamente a partir do lançamento "'.$entrada->description.'".');
        };

        if ($request->boolean('wants_tithe')) {
            $gerar('Dízimo', round($valor * $percentuais['dizimo'] / 100, 2));
        }

        if ($request->boolean('wants_offering')) {
            $oferta = $request->validated('offering_mode') === 'value'
                ? (float) Money::parse($request->validated('offering_value'))
                : round($valor * (is_numeric($request->validated('offering_percent')) ? (float) $request->validated('offering_percent') : $percentuais['oferta']) / 100, 2);

            $gerar('Oferta', $oferta);
        }
    }

    /**
     * ?recorrente=ID abre o "Novo lançamento" já preenchido com a conta recorrente
     * (o botão "Lançar" das pendências do Painel).
     *
     * @return array<string, mixed>|null
     */
    private function recorrente(Request $request): ?array
    {
        $id = $request->query('recorrente');
        $conta = ctype_digit((string) $id) && $request->user()->can('create_transactions') ? RecurringBill::find($id) : null;

        return $conta ? [
            'recurring_bill_id' => $conta->id,
            'description' => $conta->description,
            'person_id' => $conta->person_id,
            'account_id' => $conta->account_id,
            'category_id' => $conta->category_id,
            'competency_date' => now()->startOfMonth()->format('Y-m-d'),
            'due_date' => $conta->dueDateFor(now())->format('Y-m-d'),
            'amount' => $conta->default_amount !== null ? (float) $conta->default_amount : null,
        ] : null;
    }

    /** @return array<string, mixed> */
    private function linha(Transaction $t): array
    {
        return [
            'id' => $t->id,
            'type' => $t->type,
            'type_label' => $t->typeLabel(),
            'description' => $t->description,
            'competency_date' => $t->competency_date?->format('Y-m-d'),
            'due_date' => $t->due_date?->format('Y-m-d'),
            'paid_at' => $t->paid_at?->format('Y-m-d'),
            'person_id' => $t->person_id,
            'person_name' => $t->person?->name,
            'account_id' => $t->account_id,
            'account_name' => $t->account?->name,
            'destination_account_id' => $t->destination_account_id,
            'destination_account_name' => $t->destinationAccount?->name,
            'category_id' => $t->category_id,
            'category_name' => $t->category?->name,
            'installment_number' => $t->installment_number,
            'installment_total' => $t->installment_total,
            'amount' => (float) $t->amount,
            'notes' => $t->notes,
            'status' => $t->status(),
            'status_label' => $t->statusLabel(),
        ];
    }
}
