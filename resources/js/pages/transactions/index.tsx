import { Head, router } from '@inertiajs/react';
import {
    CircleCheck,
    Download,
    EllipsisVertical,
    FileSpreadsheet,
    FileText,
    Pencil,
    Plus,
    ReceiptText,
    Trash2,
} from 'lucide-react';
import { Fragment, useState } from 'react';
import CabecalhoTela from '@/components/cabecalho-tela';
import Fab from '@/components/fab';
import Filtros from '@/components/filtros';
import FormLancamento from '@/components/lancamentos/form-lancamento';
import PagarLancamento from '@/components/lancamentos/pagar-lancamento';
import {
    corValor,
    IconeTipo,
    SeloStatus,
    ValorLancamento,
} from '@/components/lancamentos/selos';
import { parcela, STATUS, TIPOS } from '@/components/lancamentos/tipos';
import type {
    Lancamento,
    OpcoesLancamento,
    Recorrente,
    TabelaDizimo,
} from '@/components/lancamentos/tipos';
import ListaVazia from '@/components/lista-vazia';
import ModalFormulario from '@/components/modal-formulario';
import Ordenavel from '@/components/ordenavel';
import type { Direcao } from '@/components/ordenavel';
import Paginacao from '@/components/paginacao';
import type { Paginado } from '@/components/paginacao';
import SeletorMes from '@/components/seletor-mes';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { useFiltros } from '@/hooks/use-filtros';
import { usePermissoes } from '@/hooks/use-permissoes';
import AppLayout from '@/layouts/app-layout';
import { confirmar } from '@/lib/alertas';
import { formatarData, formatarValor } from '@/lib/formatos';
import { cn } from '@/lib/utils';
import { destroy, index } from '@/routes/transactions';
import { excel, pdf } from '@/routes/transactions/export';
import type { BreadcrumbItem } from '@/types';

type FiltrosLancamentos = {
    competencia: string;
    tipo: string;
    status: string;
    pessoa: string;
    conta: string;
    categoria: string;
    venc_de: string;
    venc_ate: string;
    agrupar: string;
    ordem: string;
    direcao: Direcao;
};

type Grupo = { categoria: string; total: number; itens: Lancamento[] };

type Totais = {
    entradas: number;
    saidas: number;
    previsao: number;
    saldo: number;
};

/** Competência "todos os meses" (App\Support\FiltroLancamentos::TODAS). */
const TODAS = 'todas';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Lançamentos', href: index() }];

const ORDENS = [
    { value: '-asc', label: 'Padrão (atrasados primeiro)' },
    { value: 'due_date-asc', label: 'Vencimento (mais antigo)' },
    { value: 'due_date-desc', label: 'Vencimento (mais novo)' },
    { value: 'competency_date-desc', label: 'Competência (mais nova)' },
    { value: 'paid_at-desc', label: 'Pagamento (mais recente)' },
    { value: 'description-asc', label: 'Descrição (A a Z)' },
    { value: 'amount-desc', label: 'Maior valor' },
    { value: 'amount-asc', label: 'Menor valor' },
    { value: 'type-asc', label: 'Tipo' },
    { value: 'person-asc', label: 'Pessoa' },
    { value: 'account-asc', label: 'Conta' },
    { value: 'category-asc', label: 'Categoria' },
    { value: 'status-asc', label: 'Status' },
];

type Modal =
    | { tipo: 'form'; lancamento: Lancamento | null }
    | { tipo: 'pagar'; lancamento: Lancamento }
    | null;

type Acoes = {
    pagar?: () => void;
    editar?: () => void;
    excluir?: () => void;
};

export default function Lancamentos({
    lancamentos,
    grupos,
    filtros: iniciais,
    totais,
    mesAtual,
    opcoes,
    dizimo,
    editaPagos,
    recorrente,
}: {
    lancamentos: Paginado<Lancamento> | null;
    grupos: Grupo[] | null;
    filtros: FiltrosLancamentos;
    totais: Totais;
    mesAtual: string;
    opcoes: OpcoesLancamento;
    dizimo: TabelaDizimo;
    editaPagos: boolean;
    recorrente: Recorrente | null;
}) {
    const { pode } = usePermissoes();
    const [modal, setModal] = useState<Modal>(
        recorrente ? { tipo: 'form', lancamento: null } : null,
    );
    const padrao: FiltrosLancamentos = {
        competencia: mesAtual,
        tipo: '',
        status: '',
        pessoa: '',
        conta: '',
        categoria: '',
        venc_de: '',
        venc_ate: '',
        agrupar: '',
        ordem: '',
        direcao: 'asc',
    };
    const { filtros, definir, ativos } = useFiltros(index().url, iniciais, {
        apenas: ['lancamentos', 'grupos', 'totais'],
        padrao,
    });

    const ordenar = (ordem: string, direcao: Direcao) =>
        definir({ ordem, direcao });

    const acoes = (l: Lancamento): Acoes => ({
        pagar:
            pode('update_transactions') && l.type === 'expense' && !l.paid_at
                ? () => setModal({ tipo: 'pagar', lancamento: l })
                : undefined,
        editar:
            pode('update_transactions') && (!l.paid_at || editaPagos)
                ? () => setModal({ tipo: 'form', lancamento: l })
                : undefined,
        excluir: pode('delete_transactions')
            ? async () => {
                  const ok = await confirmar({
                      titulo: `Excluir o lançamento ${l.description}?`,
                      texto: 'Ele some da lista e dos totais.',
                      botao: 'Excluir',
                      perigo: true,
                  });

                  if (ok) {
                      router.delete(destroy(l.id).url, {
                          preserveScroll: true,
                      });
                  }
              }
            : undefined,
    });

    const novo = pode('create_transactions')
        ? () => setModal({ tipo: 'form', lancamento: null })
        : undefined;

    // Exportação: os mesmos filtros da tela, com a competência sempre explícita.
    const consulta = {
        query: Object.fromEntries(
            Object.entries(filtros).filter(([, v]) => v !== ''),
        ),
    };

    const itens = lancamentos?.data ?? grupos?.flatMap((g) => g.itens) ?? [];

    const cabecalho = (
        <TableHeader className="bg-muted/50">
            <TableRow>
                {(
                    [
                        ['competency_date', 'Competência', 'w-28 pl-4'],
                        ['due_date', 'Vencimento', 'w-28'],
                        ['paid_at', 'Pagamento', 'w-28'],
                        ['description', 'Descrição', ''],
                        ['account', 'Conta', 'w-40'],
                    ] as const
                ).map(([coluna, rotulo, classe]) => (
                    <TableHead key={coluna} className={classe}>
                        <Ordenavel
                            coluna={coluna}
                            rotulo={rotulo}
                            ordem={filtros.ordem}
                            direcao={filtros.direcao}
                            onOrdenar={ordenar}
                        />
                    </TableHead>
                ))}
                <TableHead className="w-32 text-right">
                    <span className="inline-flex justify-end">
                        <Ordenavel
                            coluna="amount"
                            rotulo="Valor"
                            ordem={filtros.ordem}
                            direcao={filtros.direcao}
                            onOrdenar={ordenar}
                        />
                    </span>
                </TableHead>
                <TableHead className="w-28">
                    <Ordenavel
                        coluna="status"
                        rotulo="Status"
                        ordem={filtros.ordem}
                        direcao={filtros.direcao}
                        onOrdenar={ordenar}
                    />
                </TableHead>
                <TableHead className="w-32 pr-4 text-right">Ações</TableHead>
            </TableRow>
        </TableHeader>
    );

    const linha = (l: Lancamento) => {
        const a = acoes(l);

        return (
            <TableRow key={l.id}>
                <TableCell className="pl-4 tabular-nums">
                    {formatarData(l.competency_date).slice(3)}
                </TableCell>
                <TableCell className="tabular-nums">
                    {formatarData(l.due_date) || '—'}
                </TableCell>
                <TableCell className="tabular-nums">
                    {formatarData(l.paid_at) || '—'}
                </TableCell>
                <TableCell className="whitespace-normal">
                    <div className="flex items-center gap-3">
                        <IconeTipo lancamento={l} />
                        <div className="min-w-0">
                            <p className="font-medium">{l.description}</p>
                            <Detalhes lancamento={l} />
                        </div>
                    </div>
                </TableCell>
                <TableCell className="whitespace-normal">
                    {l.account_name}
                    {l.type === 'transfer' && (
                        <span className="text-muted-foreground">
                            {' '}
                            → {l.destination_account_name}
                        </span>
                    )}
                </TableCell>
                <TableCell className="text-right">
                    <ValorLancamento lancamento={l} />
                </TableCell>
                <TableCell>
                    <SeloStatus lancamento={l} />
                </TableCell>
                <TableCell className="pr-4">
                    <div className="flex items-center justify-end gap-1">
                        {a.pagar && (
                            <Button
                                variant="outline"
                                size="sm"
                                onClick={a.pagar}
                            >
                                <CircleCheck />
                                Pagar
                            </Button>
                        )}
                        <MenuAcoes lancamento={l} acoes={a} />
                    </div>
                </TableCell>
            </TableRow>
        );
    };

    const cartao = (l: Lancamento) => {
        const a = acoes(l);

        return (
            <li key={l.id}>
                <Card className="gap-0 px-4 py-3">
                    <div className="flex items-start gap-3">
                        <button
                            type="button"
                            disabled={!a.editar}
                            onClick={a.editar}
                            className="flex min-h-11 min-w-0 flex-1 items-start gap-3 text-left"
                        >
                            <IconeTipo lancamento={l} />
                            <span className="grid min-w-0 flex-1 gap-1">
                                <span className="flex items-start justify-between gap-2">
                                    <span className="font-medium">
                                        {l.description}
                                    </span>
                                    <ValorLancamento lancamento={l} />
                                </span>
                                <span className="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-muted-foreground">
                                    <SeloStatus lancamento={l} />
                                    {l.due_date && (
                                        <span className="tabular-nums">
                                            vence {formatarData(l.due_date)}
                                        </span>
                                    )}
                                    {l.paid_at && (
                                        <span className="tabular-nums">
                                            {l.type === 'income'
                                                ? 'recebido'
                                                : 'pago'}{' '}
                                            {formatarData(l.paid_at)}
                                        </span>
                                    )}
                                </span>
                                <span className="truncate text-sm text-muted-foreground">
                                    {l.account_name}
                                    {l.type === 'transfer'
                                        ? ` → ${l.destination_account_name}`
                                        : [
                                              l.category_name,
                                              l.person_name,
                                              parcela(l),
                                          ]
                                              .filter(Boolean)
                                              .map((t) => ` · ${t}`)
                                              .join('')}
                                </span>
                            </span>
                        </button>
                        <MenuAcoes lancamento={l} acoes={a} grande />
                    </div>
                    {a.pagar && (
                        <Button
                            variant="outline"
                            className="mt-2 h-10 w-full"
                            onClick={a.pagar}
                        >
                            <CircleCheck />
                            Pagar
                        </Button>
                    )}
                </Card>
            </li>
        );
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Lançamentos" />

            <div className="mx-auto w-full max-w-7xl space-y-4 p-4 pb-24 md:p-6">
                <CabecalhoTela
                    titulo="Lançamentos"
                    descricao="Entradas, saídas e movimentações entre contas"
                    rotuloNovo="Novo lançamento"
                    onNovo={novo}
                />

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <SeletorMes
                        valor={filtros.competencia}
                        todas={TODAS}
                        mesAtual={mesAtual}
                        onMudar={(competencia) => definir({ competencia })}
                    />
                    <DropdownMenu>
                        <DropdownMenuTrigger asChild>
                            <Button variant="outline">
                                <Download />
                                Exportar
                            </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end">
                            <DropdownMenuItem asChild>
                                <a href={pdf.url(consulta)} download>
                                    <FileText />
                                    PDF
                                </a>
                            </DropdownMenuItem>
                            <DropdownMenuItem asChild>
                                <a href={excel.url(consulta)} download>
                                    <FileSpreadsheet />
                                    Excel
                                </a>
                            </DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenu>
                </div>

                <ResumoTotais totais={totais} />

                <Filtros
                    ativos={ativos([
                        'tipo',
                        'status',
                        'pessoa',
                        'conta',
                        'categoria',
                        'venc_de',
                        'venc_ate',
                        'agrupar',
                    ])}
                    onLimpar={() =>
                        definir({ ...padrao, competencia: filtros.competencia })
                    }
                >
                    <div className="grid gap-1.5 md:w-40">
                        <Label htmlFor="filtro-tipo">Tipo</Label>
                        <NativeSelect
                            id="filtro-tipo"
                            vazio="Todos"
                            opcoes={TIPOS}
                            value={filtros.tipo}
                            onChange={(e) => definir({ tipo: e.target.value })}
                        />
                    </div>
                    <div className="grid gap-1.5 md:w-36">
                        <Label htmlFor="filtro-status">Status</Label>
                        <NativeSelect
                            id="filtro-status"
                            vazio="Todos"
                            opcoes={STATUS}
                            value={filtros.status}
                            onChange={(e) =>
                                definir({ status: e.target.value })
                            }
                        />
                    </div>
                    {(
                        [
                            ['pessoa', 'Pessoa', opcoes.pessoas],
                            ['conta', 'Conta', opcoes.contas],
                            ['categoria', 'Categoria', opcoes.categorias],
                        ] as const
                    ).map(([campo, rotulo, lista]) => (
                        <div key={campo} className="grid gap-1.5 md:w-44">
                            <Label htmlFor={`filtro-${campo}`}>{rotulo}</Label>
                            <NativeSelect
                                id={`filtro-${campo}`}
                                vazio="Todas"
                                opcoes={lista}
                                value={filtros[campo]}
                                onChange={(e) =>
                                    definir({ [campo]: e.target.value })
                                }
                            />
                        </div>
                    ))}
                    <div className="grid grid-cols-2 gap-3 md:contents">
                        <div className="grid gap-1.5 md:w-40">
                            <Label htmlFor="filtro-venc-de">
                                Vencimento de
                            </Label>
                            <Input
                                id="filtro-venc-de"
                                type="date"
                                value={filtros.venc_de}
                                onChange={(e) =>
                                    definir({ venc_de: e.target.value })
                                }
                            />
                        </div>
                        <div className="grid gap-1.5 md:w-40">
                            <Label htmlFor="filtro-venc-ate">
                                Vencimento até
                            </Label>
                            <Input
                                id="filtro-venc-ate"
                                type="date"
                                value={filtros.venc_ate}
                                onChange={(e) =>
                                    definir({ venc_ate: e.target.value })
                                }
                            />
                        </div>
                    </div>
                    <div className="grid gap-1.5 md:w-56">
                        <Label htmlFor="filtro-ordem">Ordenar por</Label>
                        <NativeSelect
                            id="filtro-ordem"
                            opcoes={
                                ORDENS.some(
                                    (o) =>
                                        o.value ===
                                        `${filtros.ordem}-${filtros.direcao}`,
                                )
                                    ? ORDENS
                                    : [
                                          ...ORDENS,
                                          {
                                              value: `${filtros.ordem}-${filtros.direcao}`,
                                              label: 'Pela coluna escolhida',
                                          },
                                      ]
                            }
                            value={`${filtros.ordem}-${filtros.direcao}`}
                            onChange={(e) => {
                                const [ordem, direcao] =
                                    e.target.value.split('-');
                                ordenar(ordem, direcao as Direcao);
                            }}
                        />
                    </div>
                    <div className="flex min-h-9 items-center gap-3 md:self-end md:pb-1">
                        <Checkbox
                            id="filtro-agrupar"
                            checked={filtros.agrupar === '1'}
                            onCheckedChange={(v) =>
                                definir({ agrupar: v === true ? '1' : '' })
                            }
                            className="size-5"
                        />
                        <Label htmlFor="filtro-agrupar" className="font-normal">
                            Agrupar por categoria
                        </Label>
                    </div>
                </Filtros>

                {itens.length === 0 ? (
                    <ListaVazia
                        icone={ReceiptText}
                        texto="Nenhum lançamento encontrado para os filtros escolhidos."
                    />
                ) : grupos ? (
                    <>
                        <Card className="hidden overflow-hidden py-0 lg:block">
                            <Table>
                                {cabecalho}
                                <TableBody>
                                    {grupos.map((g) => (
                                        <Fragment key={g.categoria}>
                                            {g.itens.map(linha)}
                                            <TableRow className="bg-muted/60 font-semibold hover:bg-muted/60">
                                                <TableCell
                                                    colSpan={5}
                                                    className="pl-4 text-right"
                                                >
                                                    Total {g.categoria}
                                                </TableCell>
                                                <TableCell
                                                    className={cn(
                                                        'text-right tabular-nums',
                                                        corValor(g.total),
                                                    )}
                                                >
                                                    {formatarValor(g.total)}
                                                </TableCell>
                                                <TableCell colSpan={2} />
                                            </TableRow>
                                        </Fragment>
                                    ))}
                                </TableBody>
                            </Table>
                        </Card>
                        <div className="grid gap-5 lg:hidden">
                            {grupos.map((g) => (
                                <section
                                    key={g.categoria}
                                    className="grid gap-2"
                                >
                                    <h2 className="flex items-baseline justify-between px-1 text-sm font-semibold">
                                        {g.categoria}
                                        <span
                                            className={cn(
                                                'tabular-nums',
                                                corValor(g.total),
                                            )}
                                        >
                                            {formatarValor(g.total)}
                                        </span>
                                    </h2>
                                    <ul className="grid gap-2">
                                        {g.itens.map(cartao)}
                                    </ul>
                                </section>
                            ))}
                        </div>
                    </>
                ) : (
                    <>
                        <Card className="hidden overflow-hidden py-0 lg:block">
                            <Table>
                                {cabecalho}
                                <TableBody>{itens.map(linha)}</TableBody>
                            </Table>
                        </Card>
                        <ul className="grid gap-2 lg:hidden">
                            {itens.map(cartao)}
                        </ul>
                    </>
                )}

                {lancamentos && (
                    <Paginacao
                        pagina={lancamentos}
                        apenas={['lancamentos', 'grupos', 'totais']}
                    />
                )}
            </div>

            {novo && (
                <Fab rotulo="Novo lançamento" icone={Plus} onClick={novo} />
            )}

            <ModalFormulario
                aberto={modal?.tipo === 'form'}
                onFechar={() => setModal(null)}
                titulo={
                    modal?.tipo === 'form' && modal.lancamento
                        ? 'Editar lançamento'
                        : 'Novo lançamento'
                }
            >
                {modal?.tipo === 'form' && (
                    <FormLancamento
                        key={modal.lancamento?.id ?? 'novo'}
                        lancamento={modal.lancamento}
                        recorrente={modal.lancamento ? null : recorrente}
                        opcoes={opcoes}
                        dizimo={dizimo}
                        onFechar={() => setModal(null)}
                    />
                )}
            </ModalFormulario>

            <PagarLancamento
                lancamento={modal?.tipo === 'pagar' ? modal.lancamento : null}
                opcoes={opcoes}
                onFechar={() => setModal(null)}
            />
        </AppLayout>
    );
}

/** Pessoa · Categoria · Parcela, abaixo da descrição. */
function Detalhes({ lancamento: l }: { lancamento: Lancamento }) {
    const partes = [
        l.person_name,
        l.category_name,
        parcela(l) && `parcela ${parcela(l)}`,
    ].filter(Boolean);

    return partes.length > 0 ? (
        <p className="text-xs text-muted-foreground">{partes.join(' · ')}</p>
    ) : null;
}

function MenuAcoes({
    lancamento,
    acoes,
    grande = false,
}: {
    lancamento: Lancamento;
    acoes: Acoes;
    grande?: boolean;
}) {
    if (!acoes.editar && !acoes.excluir) {
        return null;
    }

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button
                    variant="ghost"
                    size="icon"
                    className={grande ? 'size-11 shrink-0' : 'size-8'}
                    aria-label={`Ações de ${lancamento.description}`}
                >
                    <EllipsisVertical />
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end">
                {acoes.editar && (
                    <DropdownMenuItem onSelect={acoes.editar}>
                        <Pencil />
                        Editar
                    </DropdownMenuItem>
                )}
                {acoes.excluir && (
                    <DropdownMenuItem
                        variant="destructive"
                        onSelect={acoes.excluir}
                    >
                        <Trash2 />
                        Excluir
                    </DropdownMenuItem>
                )}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}

function ResumoTotais({ totais }: { totais: Totais }) {
    const cartoes = [
        {
            rotulo: 'Entradas',
            valor: totais.entradas,
            classe: 'text-emerald-700 dark:text-emerald-400',
        },
        {
            rotulo: 'Saídas',
            dica: 'Saídas já pagas',
            valor: -totais.saidas,
            classe: 'text-red-700 dark:text-red-400',
        },
        {
            rotulo: 'Previsão de saídas',
            valor: -totais.previsao,
            classe: 'text-red-700 dark:text-red-400',
            dica: 'Saídas lançadas e ainda não pagas',
        },
        {
            rotulo: 'Saldo',
            valor: totais.saldo,
            classe: corValor(totais.saldo),
            dica: 'Entradas menos saídas pagas',
        },
    ];

    return (
        <div className="grid grid-cols-2 gap-2 md:grid-cols-4 md:gap-4">
            {cartoes.map((c) => (
                <Card key={c.rotulo} className="gap-1 px-4 py-3" title={c.dica}>
                    <p className="text-xs font-medium text-muted-foreground">
                        {c.rotulo}
                    </p>
                    <p
                        className={cn(
                            'text-lg font-semibold tabular-nums md:text-xl',
                            c.classe,
                        )}
                    >
                        R$ {formatarValor(c.valor)}
                    </p>
                </Card>
            ))}
        </div>
    );
}
