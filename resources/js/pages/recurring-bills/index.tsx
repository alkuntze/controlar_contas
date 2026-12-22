import { Head, router } from '@inertiajs/react';
import { CalendarPlus, CircleCheck, Plus, Repeat } from 'lucide-react';
import { Fragment, useState } from 'react';
import { AcoesCartao, AcoesTabela } from '@/components/acoes-linha';
import CabecalhoTela from '@/components/cabecalho-tela';
import Campo from '@/components/campo';
import CampoAtivo from '@/components/campo-ativo';
import CampoBusca from '@/components/campo-busca';
import Fab from '@/components/fab';
import Filtros from '@/components/filtros';
import Formulario from '@/components/formulario';
import ListaVazia from '@/components/lista-vazia';
import ModalFormulario, {
    AcoesModal,
    CorpoModal,
} from '@/components/modal-formulario';
import Ordenavel from '@/components/ordenavel';
import type { Direcao } from '@/components/ordenavel';
import Paginacao from '@/components/paginacao';
import type { Paginado } from '@/components/paginacao';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import type { Opcao } from '@/components/ui/native-select';
import { Spinner } from '@/components/ui/spinner';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';
import ValorInput from '@/components/valor-input';
import { useFiltros } from '@/hooks/use-filtros';
import { usePermissoes } from '@/hooks/use-permissoes';
import AppLayout from '@/layouts/app-layout';
import { confirmar } from '@/lib/alertas';
import { formatarMoeda } from '@/lib/formatos';
import { cn } from '@/lib/utils';
import {
    destroy,
    index,
    launch,
    store,
    update,
} from '@/routes/recurring-bills';
import type { BreadcrumbItem } from '@/types';

type ContaRecorrente = {
    id: number;
    description: string;
    category_id: number | null;
    category_name: string | null;
    account_id: number | null;
    account_name: string | null;
    person_id: number | null;
    person_name: string | null;
    default_amount: number | null;
    due_day: number;
    installment_total: number | null;
    installment_start: number | null;
    start_date: string | null;
    end_date: string | null;
    active: boolean;
    /** Já tem lançamento na competência do mês atual. */
    lancada: boolean;
    /** Vencimento neste mês (aaaa-mm-dd), para o "Lançar este mês". */
    vencimento_mes: string;
};

type Grupo = { categoria: string; itens: ContaRecorrente[]; total: number };

type FiltrosContas = {
    busca: string;
    categoria: string;
    conta: string;
    pessoa: string;
    ativo: string;
    agrupar: string;
    ordem: string;
    direcao: Direcao;
};

type Opcoes = { categorias: Opcao[]; contas: Opcao[]; pessoas: Opcao[] };

type Props = {
    contas: Paginado<ContaRecorrente> | null;
    grupos: Grupo[] | null;
    filtros: FiltrosContas;
    opcoes: Opcoes;
    /** Ex.: "dezembro de 2026". */
    mes: string;
    /** Primeiro dia do mês atual (aaaa-mm-dd). */
    competencia: string;
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Contas recorrentes', href: index() },
];

const padrao: FiltrosContas = {
    busca: '',
    categoria: '',
    conta: '',
    pessoa: '',
    ativo: '',
    agrupar: '',
    ordem: 'description',
    direcao: 'asc',
};

type Modal =
    | { tipo: 'form'; conta: ContaRecorrente | null }
    | { tipo: 'lancar'; conta: ContaRecorrente }
    | null;

/** Saída: valor em vermelho e negativo. */
function Valor({
    valor,
    className,
}: {
    valor: number | null;
    className?: string;
}) {
    return valor === null ? (
        <span className="text-muted-foreground">—</span>
    ) : (
        <span
            className={cn(
                'whitespace-nowrap text-red-700 tabular-nums dark:text-red-400',
                className,
            )}
        >
            -{formatarMoeda(valor)}
        </span>
    );
}

export default function ContasRecorrentes({
    contas,
    grupos,
    filtros: iniciais,
    opcoes,
    mes,
    competencia,
}: Props) {
    const { pode } = usePermissoes();
    const [modal, setModal] = useState<Modal>(null);
    const { filtros, definir, limpar, ativos } = useFiltros(
        index().url,
        iniciais,
        { apenas: ['contas', 'grupos'], padrao },
    );

    const ordenar = (ordem: string, direcao: Direcao) =>
        definir({ ordem, direcao });

    const novo = pode('create_recurring_bills')
        ? () => setModal({ tipo: 'form', conta: null })
        : undefined;
    const editar = (conta: ContaRecorrente) =>
        pode('update_recurring_bills')
            ? () => setModal({ tipo: 'form', conta })
            : undefined;
    const lancar = (conta: ContaRecorrente) =>
        pode('create_transactions') && conta.active && !conta.lancada
            ? () => setModal({ tipo: 'lancar', conta })
            : undefined;
    const excluir = (conta: ContaRecorrente) =>
        pode('delete_recurring_bills')
            ? async () => {
                  const ok = await confirmar({
                      titulo: `Excluir a conta recorrente ${conta.description}?`,
                      texto: 'Os lançamentos já feitos a partir dela continuam registrados.',
                      botao: 'Excluir',
                      perigo: true,
                  });

                  if (ok) {
                      router.delete(destroy(conta.id).url, {
                          preserveScroll: true,
                      });
                  }
              }
            : undefined;

    const itens = contas?.data ?? grupos?.flatMap((g) => g.itens) ?? [];

    /** Situação no mês: Lançado, botão "Lançar" ou Inativa. */
    const esteMes = (conta: ContaRecorrente) => {
        if (conta.lancada) {
            return (
                <Badge className="border-transparent bg-emerald-100 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-300">
                    <CircleCheck />
                    Lançado
                </Badge>
            );
        }

        if (!conta.active) {
            return <Badge variant="secondary">Inativa</Badge>;
        }

        const acao = lancar(conta);

        return acao ? (
            <Button size="sm" variant="outline" onClick={acao} className="h-8">
                <CalendarPlus />
                Lançar
            </Button>
        ) : (
            <span className="text-xs text-muted-foreground">Não lançado</span>
        );
    };

    const linhaTabela = (conta: ContaRecorrente) => (
        <TableRow key={conta.id}>
            <TableCell className="pl-4 font-medium">
                {conta.description}
            </TableCell>
            <TableCell>{conta.category_name ?? '—'}</TableCell>
            <TableCell className="text-muted-foreground">
                {conta.account_name ?? '—'}
            </TableCell>
            <TableCell className="text-muted-foreground">
                {conta.person_name ?? '—'}
            </TableCell>
            <TableCell className="text-center tabular-nums">
                {conta.due_day}
            </TableCell>
            <TableCell className="text-right">
                <Valor valor={conta.default_amount} />
            </TableCell>
            <TableCell>{esteMes(conta)}</TableCell>
            <TableCell className="pr-4">
                <AcoesTabela
                    nome={conta.description}
                    onEditar={editar(conta)}
                    onExcluir={excluir(conta)}
                />
            </TableCell>
        </TableRow>
    );

    const cartao = (conta: ContaRecorrente) => (
        <li key={conta.id}>
            <Card className="gap-3 px-4 py-3">
                <div className="flex items-start gap-3">
                    <button
                        type="button"
                        disabled={!editar(conta)}
                        onClick={editar(conta)}
                        className="flex min-h-11 min-w-0 flex-1 flex-col items-start gap-1 text-left"
                    >
                        <span className="flex w-full items-baseline justify-between gap-2">
                            <span className="font-medium">
                                {conta.description}
                            </span>
                            <Valor
                                valor={conta.default_amount}
                                className="text-sm"
                            />
                        </span>
                        <span className="text-sm text-muted-foreground">
                            Vence dia {conta.due_day}
                            {!filtros.agrupar &&
                                conta.category_name &&
                                ` · ${conta.category_name}`}
                        </span>
                        {(conta.account_name || conta.person_name) && (
                            <span className="truncate text-sm text-muted-foreground">
                                {[conta.account_name, conta.person_name]
                                    .filter(Boolean)
                                    .join(' · ')}
                            </span>
                        )}
                    </button>
                    <AcoesCartao
                        nome={conta.description}
                        onEditar={editar(conta)}
                        onExcluir={excluir(conta)}
                    />
                </div>
                <div className="flex items-center justify-between border-t pt-3 text-sm">
                    <span className="text-muted-foreground">Este mês</span>
                    {esteMes(conta)}
                </div>
            </Card>
        </li>
    );

    const cabecalho = (
        <TableHeader className="bg-muted/50">
            <TableRow>
                <TableHead className="pl-4">
                    <Ordenavel
                        coluna="description"
                        rotulo="Descrição"
                        ordem={filtros.ordem}
                        direcao={filtros.direcao}
                        onOrdenar={ordenar}
                    />
                </TableHead>
                <TableHead>Categoria</TableHead>
                <TableHead>Conta</TableHead>
                <TableHead>Pessoa</TableHead>
                <TableHead className="w-24 text-center">
                    <Ordenavel
                        coluna="due_day"
                        rotulo="Venc."
                        ordem={filtros.ordem}
                        direcao={filtros.direcao}
                        onOrdenar={ordenar}
                    />
                </TableHead>
                <TableHead className="w-36 text-right">
                    <Ordenavel
                        coluna="default_amount"
                        rotulo="Valor padrão"
                        ordem={filtros.ordem}
                        direcao={filtros.direcao}
                        onOrdenar={ordenar}
                    />
                </TableHead>
                <TableHead className="w-32">Este mês</TableHead>
                <TableHead className="w-44 pr-4 text-right">Ações</TableHead>
            </TableRow>
        </TableHeader>
    );

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Contas recorrentes" />

            <div className="mx-auto w-full max-w-7xl space-y-4 p-4 pb-24 md:p-6">
                <CabecalhoTela
                    titulo="Contas recorrentes"
                    descricao={`Contas que se repetem todo mês. "Este mês" mostra a situação em ${mes}.`}
                    rotuloNovo="Nova conta recorrente"
                    onNovo={novo}
                />

                <Filtros
                    ativos={ativos(['categoria', 'conta', 'pessoa', 'ativo'])}
                    onLimpar={limpar}
                    busca={
                        <CampoBusca
                            valor={filtros.busca}
                            onMudar={(busca) =>
                                definir({ busca }, { esperar: true })
                            }
                            placeholder="Descrição..."
                        />
                    }
                >
                    {(
                        [
                            ['categoria', 'Categoria', opcoes.categorias],
                            ['conta', 'Conta', opcoes.contas],
                            ['pessoa', 'Pessoa', opcoes.pessoas],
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
                    <div className="grid gap-1.5 md:w-32">
                        <Label htmlFor="filtro-ativo">Situação</Label>
                        <NativeSelect
                            id="filtro-ativo"
                            vazio="Todas"
                            opcoes={[
                                { value: '1', label: 'Ativas' },
                                { value: '0', label: 'Inativas' },
                            ]}
                            value={filtros.ativo}
                            onChange={(e) => definir({ ativo: e.target.value })}
                        />
                    </div>
                    <div className="grid gap-1.5 md:hidden">
                        <Label htmlFor="filtro-ordem">Ordenar por</Label>
                        <NativeSelect
                            id="filtro-ordem"
                            opcoes={[
                                {
                                    value: 'description-asc',
                                    label: 'Descrição (A a Z)',
                                },
                                {
                                    value: 'due_day-asc',
                                    label: 'Dia de vencimento',
                                },
                                {
                                    value: 'default_amount-desc',
                                    label: 'Maior valor',
                                },
                                {
                                    value: 'default_amount-asc',
                                    label: 'Menor valor',
                                },
                            ]}
                            value={`${filtros.ordem}-${filtros.direcao}`}
                            onChange={(e) => {
                                const [ordem, direcao] =
                                    e.target.value.split('-');
                                ordenar(ordem, direcao as Direcao);
                            }}
                        />
                    </div>
                    <div className="flex h-9 items-center gap-2 self-end">
                        <Checkbox
                            id="agrupar"
                            checked={filtros.agrupar === '1'}
                            onCheckedChange={(v) =>
                                definir({ agrupar: v === true ? '1' : '' })
                            }
                            className="size-5"
                        />
                        <Label htmlFor="agrupar">Agrupar por categoria</Label>
                    </div>
                </Filtros>

                {itens.length === 0 ? (
                    <ListaVazia
                        icone={Repeat}
                        texto="Nenhuma conta recorrente encontrada."
                    />
                ) : grupos ? (
                    <>
                        <Card className="hidden overflow-hidden py-0 md:block">
                            <Table>
                                {cabecalho}
                                <TableBody>
                                    {grupos.map((grupo) => (
                                        <Fragment key={grupo.categoria}>
                                            {grupo.itens.map(linhaTabela)}
                                            <TableRow className="bg-primary/5 font-semibold hover:bg-primary/5">
                                                <TableCell
                                                    colSpan={5}
                                                    className="pl-4 text-right"
                                                >
                                                    Total {grupo.categoria}
                                                </TableCell>
                                                <TableCell className="text-right">
                                                    <Valor
                                                        valor={grupo.total}
                                                    />
                                                </TableCell>
                                                <TableCell colSpan={2} />
                                            </TableRow>
                                        </Fragment>
                                    ))}
                                </TableBody>
                            </Table>
                        </Card>

                        <div className="space-y-5 md:hidden">
                            {grupos.map((grupo) => (
                                <section
                                    key={grupo.categoria}
                                    className="space-y-2"
                                >
                                    <h3 className="flex items-baseline justify-between px-1 text-sm font-semibold">
                                        {grupo.categoria}
                                        <Valor valor={grupo.total} />
                                    </h3>
                                    <ul className="grid gap-2">
                                        {grupo.itens.map(cartao)}
                                    </ul>
                                </section>
                            ))}
                        </div>
                    </>
                ) : (
                    <>
                        <Card className="hidden overflow-hidden py-0 md:block">
                            <Table>
                                {cabecalho}
                                <TableBody>{itens.map(linhaTabela)}</TableBody>
                            </Table>
                        </Card>
                        <ul className="grid gap-2 md:hidden">
                            {itens.map(cartao)}
                        </ul>
                    </>
                )}

                {contas && <Paginacao pagina={contas} apenas={['contas']} />}
            </div>

            {novo && (
                <Fab
                    rotulo="Nova conta recorrente"
                    icone={Plus}
                    onClick={novo}
                />
            )}

            <FormContaRecorrente
                modal={modal?.tipo === 'form' ? modal : null}
                opcoes={opcoes}
                onFechar={() => setModal(null)}
            />
            <LancarEsteMes
                conta={modal?.tipo === 'lancar' ? modal.conta : null}
                opcoes={opcoes}
                mes={mes}
                competencia={competencia}
                onFechar={() => setModal(null)}
            />
        </AppLayout>
    );
}

function hoje(): string {
    const d = new Date();

    return new Date(d.getTime() - d.getTimezoneOffset() * 60000)
        .toISOString()
        .slice(0, 10);
}

function FormContaRecorrente({
    modal,
    opcoes,
    onFechar,
}: {
    modal: { conta: ContaRecorrente | null } | null;
    opcoes: Opcoes;
    onFechar: () => void;
}) {
    const conta = modal?.conta ?? null;
    const rota = conta ? update.form(conta.id) : store.form();

    return (
        <ModalFormulario
            aberto={modal !== null}
            onFechar={onFechar}
            titulo={conta ? 'Editar conta recorrente' : 'Nova conta recorrente'}
        >
            {modal && (
                <Formulario
                    key={conta?.id ?? 'nova'}
                    {...rota}
                    legenda={false}
                    options={{ preserveScroll: true }}
                    onSuccess={onFechar}
                    className="flex min-h-0 flex-1 flex-col"
                >
                    {({ processing, errors }) => (
                        <>
                            <CorpoModal>
                                <Campo
                                    id="description"
                                    rotulo="Descrição"
                                    erro={errors.description}
                                >
                                    <Input
                                        id="description"
                                        name="description"
                                        defaultValue={conta?.description ?? ''}
                                        required
                                        maxLength={255}
                                        autoFocus
                                        autoComplete="off"
                                        placeholder="Ex.: Água"
                                    />
                                </Campo>

                                <div className="grid gap-4 sm:grid-cols-2">
                                    <Campo
                                        id="category_id"
                                        rotulo="Categoria"
                                        erro={errors.category_id}
                                    >
                                        <NativeSelect
                                            id="category_id"
                                            name="category_id"
                                            vazio="Selecione..."
                                            opcoes={opcoes.categorias}
                                            defaultValue={
                                                conta?.category_id ?? ''
                                            }
                                            required
                                        />
                                    </Campo>
                                    <Campo
                                        id="default_amount"
                                        rotulo="Valor padrão"
                                        erro={errors.default_amount}
                                    >
                                        <ValorInput
                                            id="default_amount"
                                            name="default_amount"
                                            inicial={conta?.default_amount}
                                        />
                                    </Campo>
                                    <Campo
                                        id="account_id"
                                        rotulo="Conta de pagamento"
                                        erro={errors.account_id}
                                    >
                                        <NativeSelect
                                            id="account_id"
                                            name="account_id"
                                            vazio="— Nenhuma —"
                                            opcoes={opcoes.contas}
                                            defaultValue={
                                                conta?.account_id ?? ''
                                            }
                                        />
                                    </Campo>
                                    <Campo
                                        id="person_id"
                                        rotulo="Pessoa"
                                        erro={errors.person_id}
                                    >
                                        <NativeSelect
                                            id="person_id"
                                            name="person_id"
                                            vazio="— Nenhuma —"
                                            opcoes={opcoes.pessoas}
                                            defaultValue={
                                                conta?.person_id ?? ''
                                            }
                                        />
                                    </Campo>
                                </div>

                                <div className="grid grid-cols-3 gap-4">
                                    <Campo
                                        id="due_day"
                                        rotulo="Dia de venc."
                                        erro={errors.due_day}
                                    >
                                        <Input
                                            id="due_day"
                                            name="due_day"
                                            type="number"
                                            inputMode="numeric"
                                            min={1}
                                            max={31}
                                            defaultValue={conta?.due_day ?? 1}
                                            required
                                        />
                                    </Campo>
                                    <Campo
                                        id="installment_start"
                                        rotulo="Parcela inicial"
                                        erro={errors.installment_start}
                                    >
                                        <Input
                                            id="installment_start"
                                            name="installment_start"
                                            type="number"
                                            inputMode="numeric"
                                            min={1}
                                            defaultValue={
                                                conta?.installment_start ?? ''
                                            }
                                        />
                                    </Campo>
                                    <Campo
                                        id="installment_total"
                                        rotulo="Total de parcelas"
                                        erro={errors.installment_total}
                                    >
                                        <Input
                                            id="installment_total"
                                            name="installment_total"
                                            type="number"
                                            inputMode="numeric"
                                            min={1}
                                            defaultValue={
                                                conta?.installment_total ?? ''
                                            }
                                        />
                                    </Campo>
                                </div>

                                <div className="grid grid-cols-2 gap-4">
                                    <Campo
                                        id="start_date"
                                        rotulo="Início"
                                        erro={errors.start_date}
                                    >
                                        <Input
                                            id="start_date"
                                            name="start_date"
                                            type="date"
                                            defaultValue={
                                                conta?.start_date ?? hoje()
                                            }
                                            required
                                        />
                                    </Campo>
                                    <Campo
                                        id="end_date"
                                        rotulo="Fim"
                                        erro={errors.end_date}
                                    >
                                        <Input
                                            id="end_date"
                                            name="end_date"
                                            type="date"
                                            defaultValue={conta?.end_date ?? ''}
                                        />
                                    </Campo>
                                </div>

                                <CampoAtivo
                                    inicial={conta?.active ?? true}
                                    rotulo="Ativa (pode ser lançada todo mês)"
                                />
                            </CorpoModal>
                            <AcoesModal>
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={onFechar}
                                >
                                    Cancelar
                                </Button>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    Salvar
                                </Button>
                            </AcoesModal>
                        </>
                    )}
                </Formulario>
            )}
        </ModalFormulario>
    );
}

/**
 * "Lançar este mês": cria a saída do mês a partir da conta recorrente.
 * Os campos vêm preenchidos com os dados dela; a pessoa confere e ajusta antes de salvar.
 */
function LancarEsteMes({
    conta,
    opcoes,
    mes,
    competencia,
    onFechar,
}: {
    conta: ContaRecorrente | null;
    opcoes: Opcoes;
    mes: string;
    competencia: string;
    onFechar: () => void;
}) {
    return (
        <ModalFormulario
            aberto={conta !== null}
            onFechar={onFechar}
            titulo="Lançar este mês"
            descricao={
                conta
                    ? `Saída de "${conta.description}" em ${mes}. Confira os valores antes de salvar.`
                    : undefined
            }
        >
            {conta && (
                <Formulario
                    key={conta.id}
                    {...launch.form(conta.id)}
                    legenda={false}
                    options={{ preserveScroll: true }}
                    onSuccess={onFechar}
                    className="flex min-h-0 flex-1 flex-col"
                >
                    {({ processing, errors }) => (
                        <>
                            <CorpoModal>
                                <Campo
                                    id="l-description"
                                    rotulo="Descrição"
                                    erro={errors.description}
                                >
                                    <Input
                                        id="l-description"
                                        name="description"
                                        defaultValue={conta.description}
                                        required
                                        maxLength={255}
                                        autoComplete="off"
                                    />
                                </Campo>

                                <div className="grid gap-4 sm:grid-cols-2">
                                    <Campo
                                        id="l-amount"
                                        rotulo="Valor"
                                        erro={errors.amount}
                                    >
                                        <ValorInput
                                            id="l-amount"
                                            name="amount"
                                            inicial={conta.default_amount}
                                            required
                                        />
                                    </Campo>
                                    <Campo
                                        id="l-account_id"
                                        rotulo="Conta"
                                        erro={errors.account_id}
                                    >
                                        <NativeSelect
                                            id="l-account_id"
                                            name="account_id"
                                            vazio="Selecione..."
                                            opcoes={opcoes.contas}
                                            defaultValue={
                                                conta.account_id ?? ''
                                            }
                                            required
                                        />
                                    </Campo>
                                    <Campo
                                        id="l-category_id"
                                        rotulo="Categoria"
                                        erro={errors.category_id}
                                    >
                                        <NativeSelect
                                            id="l-category_id"
                                            name="category_id"
                                            vazio="— Nenhuma —"
                                            opcoes={opcoes.categorias}
                                            defaultValue={
                                                conta.category_id ?? ''
                                            }
                                        />
                                    </Campo>
                                    <Campo
                                        id="l-person_id"
                                        rotulo="Pessoa"
                                        erro={errors.person_id}
                                    >
                                        <NativeSelect
                                            id="l-person_id"
                                            name="person_id"
                                            vazio="— Nenhuma —"
                                            opcoes={opcoes.pessoas}
                                            defaultValue={conta.person_id ?? ''}
                                        />
                                    </Campo>
                                </div>

                                <div className="grid gap-4 sm:grid-cols-3">
                                    <Campo
                                        id="l-competency_date"
                                        rotulo="Competência"
                                        erro={errors.competency_date}
                                    >
                                        <Input
                                            id="l-competency_date"
                                            name="competency_date"
                                            type="date"
                                            defaultValue={competencia}
                                            required
                                        />
                                    </Campo>
                                    <Campo
                                        id="l-due_date"
                                        rotulo="Vencimento"
                                        erro={errors.due_date}
                                    >
                                        <Input
                                            id="l-due_date"
                                            name="due_date"
                                            type="date"
                                            defaultValue={conta.vencimento_mes}
                                        />
                                    </Campo>
                                    <Campo
                                        id="l-paid_at"
                                        rotulo="Pagamento"
                                        erro={errors.paid_at}
                                    >
                                        <Input
                                            id="l-paid_at"
                                            name="paid_at"
                                            type="date"
                                        />
                                    </Campo>
                                </div>

                                <div className="grid grid-cols-2 gap-4">
                                    <Campo
                                        id="l-installment_number"
                                        rotulo="Parcela atual"
                                        erro={errors.installment_number}
                                    >
                                        <Input
                                            id="l-installment_number"
                                            name="installment_number"
                                            type="number"
                                            inputMode="numeric"
                                            min={1}
                                        />
                                    </Campo>
                                    <Campo
                                        id="l-installment_total"
                                        rotulo="Total de parcelas"
                                        erro={errors.installment_total}
                                    >
                                        <Input
                                            id="l-installment_total"
                                            name="installment_total"
                                            type="number"
                                            inputMode="numeric"
                                            min={1}
                                        />
                                    </Campo>
                                </div>

                                <Campo
                                    id="l-notes"
                                    rotulo="Observações"
                                    erro={errors.notes}
                                >
                                    <Textarea
                                        id="l-notes"
                                        name="notes"
                                        rows={2}
                                    />
                                </Campo>
                            </CorpoModal>
                            <AcoesModal>
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={onFechar}
                                >
                                    Cancelar
                                </Button>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    Lançar
                                </Button>
                            </AcoesModal>
                        </>
                    )}
                </Formulario>
            )}
        </ModalFormulario>
    );
}
