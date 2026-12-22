import { Head, Link, router } from '@inertiajs/react';
import {
    AlertTriangle,
    CalendarClock,
    CalendarDays,
    HandCoins,
    KeyRound,
    Landmark,
    Scale,
    ShieldCheck,
    TrendingDown,
    TrendingUp,
    UserCog,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';
import Heading from '@/components/heading';
import Barras from '@/components/painel/barras';
import type { Item } from '@/components/painel/barras';
import Tendencia from '@/components/painel/tendencia';
import type { Mes } from '@/components/painel/tendencia';
import SeletorMes from '@/components/seletor-mes';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Table,
    TableBody,
    TableCell,
    TableFooter,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { usePermissoes } from '@/hooks/use-permissoes';
import AppLayout from '@/layouts/app-layout';
import { formatarData, formatarValor } from '@/lib/formatos';
import { cn } from '@/lib/utils';
import { dashboard } from '@/routes';
import { index as permissoesIndex } from '@/routes/permissions';
import { index as papeisIndex } from '@/routes/roles';
import { index as lancamentos } from '@/routes/transactions';
import { index as usuariosIndex } from '@/routes/users';
import type { BreadcrumbItem } from '@/types';

type Kpis = {
    entradas: number;
    saidas: number;
    saldo: number;
    previsao: number;
    saldoPrevisto: number;
    dizimo: number;
    oferta: number;
    saldoTotal?: number;
};

type Vencimento = {
    id: number;
    description: string;
    account_name: string | null;
    due_date: string;
    type: string;
    amount: number;
};

type Carteira = {
    nome: string;
    entradas: number;
    saidas: number;
    saldo: number;
};

type Pendente = {
    id: number;
    description: string;
    category_name: string | null;
    due_day: number;
    default_amount: number | null;
};

type Props = {
    competencia: string;
    mesAtual: string;
    administrador: boolean;
    vinculado: boolean;
    kpis: Kpis;
    vencimentos: {
        atrasadas: Vencimento[];
        hoje: Vencimento[];
        proximos: Vencimento[];
    };
    tendencia: Mes[];
    porCategoria: Item[];
    recorrentesPendentes: Pendente[];
    // Só para o Administrador:
    carteiras?: Carteira[];
    carteirasTotal?: { entradas: number; saidas: number; saldo: number };
    saldoPorConta?: Item[];
    porPessoa?: Item[];
    sistema?: { usuarios: number; papeis: number; permissoes: number };
};

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Painel', href: dashboard() }];

const verde = 'text-emerald-700 dark:text-emerald-400';
const vermelho = 'text-red-700 dark:text-red-400';
const sinal = (v: number) => (v < 0 ? vermelho : '');

export default function Painel(props: Props) {
    const { competencia, mesAtual, administrador, vinculado, kpis } = props;

    const mudarMes = (mes: string) =>
        router.get(
            dashboard().url,
            mes === mesAtual ? {} : { competencia: mes },
            { preserveState: true, preserveScroll: true, replace: true },
        );

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Painel" />

            <div className="mx-auto w-full max-w-7xl space-y-6 p-4 pb-12 md:p-6">
                <div className="flex flex-wrap items-end justify-between gap-4">
                    <Heading
                        title="Painel"
                        description={
                            administrador
                                ? 'Resumo das finanças de todos'
                                : 'Resumo dos seus lançamentos'
                        }
                    />
                    <SeletorMes
                        valor={competencia}
                        mesAtual={mesAtual}
                        onMudar={mudarMes}
                    />
                </div>

                {!vinculado && (
                    <Alert>
                        <AlertTriangle />
                        <AlertDescription>
                            Sua conta ainda não está vinculada a uma pessoa
                            cadastrada. Peça a um administrador para fazer essa
                            associação, para que o Painel mostre seus dados
                            financeiros.
                        </AlertDescription>
                    </Alert>
                )}

                {/* Números do mês */}
                <section className="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-4">
                    <Kpi
                        icone={TrendingUp}
                        rotulo="Entradas do mês"
                        valor={kpis.entradas}
                        classe={verde}
                    />
                    <Kpi
                        icone={TrendingDown}
                        rotulo="Saídas do mês"
                        valor={-kpis.saidas}
                        classe={vermelho}
                        dica="Só o que já foi pago"
                    />
                    <Kpi
                        icone={Scale}
                        rotulo="Saldo do mês"
                        valor={kpis.saldo}
                        classe={kpis.saldo >= 0 ? verde : vermelho}
                    />
                    <Kpi
                        icone={CalendarClock}
                        rotulo="Previsão de saídas"
                        valor={-kpis.previsao}
                        classe={vermelho}
                        dica="Saídas do mês lançadas e ainda não pagas (pendentes ou atrasadas)"
                    />
                    <Kpi
                        icone={Scale}
                        rotulo="Saldo previsto"
                        valor={kpis.saldoPrevisto}
                        classe={kpis.saldoPrevisto >= 0 ? verde : vermelho}
                        dica="Saldo do mês descontando a previsão de saídas"
                    />
                    {kpis.saldoTotal !== undefined && (
                        <Kpi
                            icone={Landmark}
                            rotulo="Saldo total em contas"
                            valor={kpis.saldoTotal}
                            classe={sinal(kpis.saldoTotal)}
                            dica="Saldo acumulado de todas as contas ativas, desde o início"
                        />
                    )}
                    <Kpi
                        icone={HandCoins}
                        rotulo="Dízimo do mês"
                        valor={-kpis.dizimo}
                        classe={vermelho}
                    />
                    <Kpi
                        icone={HandCoins}
                        rotulo="Oferta do mês"
                        valor={-kpis.oferta}
                        classe={vermelho}
                    />
                </section>

                {/* Vencimentos */}
                <section className="grid gap-3 lg:grid-cols-3">
                    <ListaVencimentos
                        titulo="Atrasadas"
                        tom="vermelho"
                        itens={props.vencimentos.atrasadas}
                        vazio="Nenhuma conta atrasada."
                        verTodas={
                            lancamentos({
                                query: {
                                    competencia: 'todas',
                                    status: 'overdue',
                                },
                            }).url
                        }
                    />
                    <ListaVencimentos
                        titulo="Vencem hoje"
                        tom="ambar"
                        itens={props.vencimentos.hoje}
                        vazio="Nenhuma conta vence hoje."
                        mostrarValor
                    />
                    <ListaVencimentos
                        titulo="Próximos 30 dias"
                        tom="neutro"
                        itens={props.vencimentos.proximos}
                        vazio="Nenhum vencimento nos próximos 30 dias."
                    />
                </section>

                <section className="grid gap-4 lg:grid-cols-2">
                    <Painelzinho
                        titulo="Entradas × Saídas"
                        descricao="Últimos 6 meses até o mês escolhido"
                    >
                        <Tendencia meses={props.tendencia} />
                    </Painelzinho>
                    <Painelzinho
                        titulo="Despesas por categoria"
                        descricao="Saídas do mês, pagas ou não"
                    >
                        <Barras
                            itens={props.porCategoria}
                            tipo="saida"
                            vazio="Nenhuma despesa lançada neste mês."
                        />
                    </Painelzinho>

                    {props.carteiras && props.carteirasTotal && (
                        <Painelzinho
                            titulo="Carteiras"
                            descricao="Entradas, saídas e saldo do mês em cada conta (inclui movimentações entre contas)"
                            className="lg:col-span-2"
                        >
                            <Carteiras
                                carteiras={props.carteiras}
                                total={props.carteirasTotal}
                            />
                        </Painelzinho>
                    )}
                    {props.saldoPorConta && (
                        <Painelzinho
                            titulo="Saldo por conta"
                            descricao="Saldo acumulado de cada conta ativa"
                        >
                            <Barras
                                itens={props.saldoPorConta}
                                tipo="saldo"
                                vazio="Nenhuma conta cadastrada."
                            />
                        </Painelzinho>
                    )}
                    {props.porPessoa && (
                        <Painelzinho
                            titulo="Gastos por pessoa"
                            descricao="Saídas do mês, pagas ou não"
                        >
                            <Barras
                                itens={props.porPessoa}
                                tipo="saida"
                                vazio="Nenhuma despesa lançada neste mês."
                            />
                        </Painelzinho>
                    )}
                </section>

                <RecorrentesPendentes contas={props.recorrentesPendentes} />

                {props.sistema && (
                    <section className="grid grid-cols-3 gap-3">
                        <Contagem
                            icone={UserCog}
                            rotulo="Usuários"
                            valor={props.sistema.usuarios}
                            href={usuariosIndex().url}
                        />
                        <Contagem
                            icone={ShieldCheck}
                            rotulo="Papéis"
                            valor={props.sistema.papeis}
                            href={papeisIndex().url}
                        />
                        <Contagem
                            icone={KeyRound}
                            rotulo="Permissões"
                            valor={props.sistema.permissoes}
                            href={permissoesIndex().url}
                        />
                    </section>
                )}
            </div>
        </AppLayout>
    );
}

function Kpi({
    icone: Icone,
    rotulo,
    valor,
    classe,
    dica,
}: {
    icone: LucideIcon;
    rotulo: string;
    valor: number;
    classe?: string;
    dica?: string;
}) {
    return (
        <Card className="gap-2 px-4 py-4" title={dica}>
            <p className="flex items-center gap-2 text-xs font-medium text-muted-foreground">
                <Icone className="size-4" />
                {rotulo}
            </p>
            <p
                className={cn(
                    'text-lg font-semibold tabular-nums md:text-2xl',
                    classe,
                )}
            >
                R$ {formatarValor(valor)}
            </p>
        </Card>
    );
}

function Painelzinho({
    titulo,
    descricao,
    className,
    children,
}: {
    titulo: string;
    descricao?: string;
    className?: string;
    children: ReactNode;
}) {
    return (
        <Card className={cn('gap-4', className)}>
            <CardHeader>
                <CardTitle className="text-base">{titulo}</CardTitle>
                {descricao && <CardDescription>{descricao}</CardDescription>}
            </CardHeader>
            <CardContent>{children}</CardContent>
        </Card>
    );
}

const TONS = {
    vermelho: 'border-t-red-500',
    ambar: 'border-t-amber-500',
    neutro: 'border-t-emerald-500',
};

function ListaVencimentos({
    titulo,
    tom,
    itens,
    vazio,
    mostrarValor = false,
    verTodas,
}: {
    titulo: string;
    tom: keyof typeof TONS;
    itens: Vencimento[];
    vazio: string;
    mostrarValor?: boolean;
    verTodas?: string;
}) {
    return (
        <Card className={cn('gap-3 border-t-4 py-4', TONS[tom])}>
            <div className="flex items-center justify-between gap-2 px-4">
                <h2 className="text-sm font-semibold">
                    {titulo}{' '}
                    <span className="font-normal text-muted-foreground">
                        ({itens.length})
                    </span>
                </h2>
                {verTodas && itens.length > 0 && (
                    <Button
                        variant="link"
                        size="sm"
                        className="h-auto p-0"
                        asChild
                    >
                        <Link href={verTodas}>Ver em Lançamentos</Link>
                    </Button>
                )}
            </div>
            {itens.length === 0 ? (
                <p className="px-4 text-sm text-muted-foreground">{vazio}</p>
            ) : (
                <ul className="max-h-64 divide-y overflow-y-auto px-4 text-sm">
                    {itens.map((v) => (
                        <li
                            key={v.id}
                            className="flex items-start justify-between gap-3 py-2"
                        >
                            <span className="min-w-0">
                                <span className="block truncate font-medium">
                                    {v.description}
                                </span>
                                <span className="block truncate text-xs text-muted-foreground">
                                    {v.account_name}
                                </span>
                            </span>
                            <span className="shrink-0 text-right tabular-nums">
                                {mostrarValor ? (
                                    <span
                                        className={
                                            v.type === 'expense'
                                                ? vermelho
                                                : verde
                                        }
                                    >
                                        {v.type === 'expense' && '-'}
                                        {formatarValor(v.amount)}
                                    </span>
                                ) : (
                                    <>
                                        <span className="block">
                                            {formatarData(v.due_date).slice(
                                                0,
                                                5,
                                            )}
                                        </span>
                                        <span className="block text-xs text-muted-foreground">
                                            {v.type === 'expense' && '-'}
                                            {formatarValor(v.amount)}
                                        </span>
                                    </>
                                )}
                            </span>
                        </li>
                    ))}
                </ul>
            )}
        </Card>
    );
}

function Carteiras({
    carteiras,
    total,
}: {
    carteiras: Carteira[];
    total: { entradas: number; saidas: number; saldo: number };
}) {
    if (carteiras.length === 0) {
        return (
            <p className="text-sm text-muted-foreground">
                Nenhuma conta cadastrada.
            </p>
        );
    }

    const valor = (v: number, cor: string, negativo = false) => (
        <span
            className={cn(
                'tabular-nums',
                v === 0 ? 'text-muted-foreground' : cor,
            )}
        >
            {negativo && v > 0 && '-'}
            {formatarValor(v)}
        </span>
    );

    return (
        <div className="-mx-6 overflow-x-auto px-6">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Conta</TableHead>
                        <TableHead className="text-right">Entradas</TableHead>
                        <TableHead className="text-right">Saídas</TableHead>
                        <TableHead className="text-right">Saldo</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {carteiras.map((c) => (
                        <TableRow key={c.nome}>
                            <TableCell className="font-medium">
                                {c.nome}
                            </TableCell>
                            <TableCell className="text-right">
                                {valor(c.entradas, verde)}
                            </TableCell>
                            <TableCell className="text-right">
                                {valor(c.saidas, vermelho, true)}
                            </TableCell>
                            <TableCell
                                className={cn(
                                    'text-right font-medium tabular-nums',
                                    sinal(c.saldo),
                                )}
                            >
                                R$ {formatarValor(c.saldo)}
                            </TableCell>
                        </TableRow>
                    ))}
                </TableBody>
                <TableFooter>
                    <TableRow>
                        <TableCell title="Sem as movimentações entre contas, que só mudam o dinheiro de lugar">
                            Total
                        </TableCell>
                        <TableCell className="text-right">
                            {valor(total.entradas, verde)}
                        </TableCell>
                        <TableCell className="text-right">
                            {valor(total.saidas, vermelho, true)}
                        </TableCell>
                        <TableCell
                            className={cn(
                                'text-right tabular-nums',
                                sinal(total.saldo),
                            )}
                        >
                            R$ {formatarValor(total.saldo)}
                        </TableCell>
                    </TableRow>
                </TableFooter>
            </Table>
        </div>
    );
}

function RecorrentesPendentes({ contas }: { contas: Pendente[] }) {
    const { pode } = usePermissoes();

    return (
        <Card className="gap-3">
            <CardHeader>
                <CardTitle className="flex items-center gap-2 text-base">
                    <CalendarDays className="size-4" />
                    Contas recorrentes não lançadas neste mês ({contas.length})
                </CardTitle>
            </CardHeader>
            <CardContent>
                {contas.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        Todas as contas recorrentes já têm lançamento neste mês.
                    </p>
                ) : (
                    <ul className="grid gap-x-6 divide-y text-sm md:grid-cols-2 md:divide-y-0">
                        {contas.map((c) => (
                            <li
                                key={c.id}
                                className="flex min-h-11 items-center justify-between gap-3 py-2 md:border-b"
                            >
                                <span className="min-w-0">
                                    <span className="block truncate font-medium">
                                        {c.description}
                                    </span>
                                    <span className="block truncate text-xs text-muted-foreground">
                                        {[
                                            c.category_name,
                                            `vence dia ${c.due_day}`,
                                            c.default_amount !== null &&
                                                `R$ ${formatarValor(c.default_amount)}`,
                                        ]
                                            .filter(Boolean)
                                            .join(' · ')}
                                    </span>
                                </span>
                                {pode('create_transactions') && (
                                    <Button variant="outline" size="sm" asChild>
                                        <Link
                                            href={
                                                lancamentos({
                                                    query: { recorrente: c.id },
                                                }).url
                                            }
                                        >
                                            Lançar
                                        </Link>
                                    </Button>
                                )}
                            </li>
                        ))}
                    </ul>
                )}
            </CardContent>
        </Card>
    );
}

function Contagem({
    icone: Icone,
    rotulo,
    valor,
    href,
}: {
    icone: LucideIcon;
    rotulo: string;
    valor: number;
    href: string;
}) {
    return (
        <Link
            href={href}
            prefetch
            className="rounded-xl focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
        >
            <Card className="gap-1 px-4 py-3 transition-colors hover:bg-muted/50">
                <p className="flex items-center gap-2 text-xs font-medium text-muted-foreground">
                    <Icone className="size-4" />
                    {rotulo}
                </p>
                <p className="text-xl font-semibold tabular-nums">{valor}</p>
            </Card>
        </Link>
    );
}
