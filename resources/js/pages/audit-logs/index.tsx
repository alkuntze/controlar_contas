import { Head } from '@inertiajs/react';
import { ChevronDown, ScrollText } from 'lucide-react';
import { Fragment, useState } from 'react';
import CampoBusca from '@/components/campo-busca';
import Filtros from '@/components/filtros';
import Heading from '@/components/heading';
import ListaVazia from '@/components/lista-vazia';
import Paginacao from '@/components/paginacao';
import type { Paginado } from '@/components/paginacao';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import type { Opcao } from '@/components/ui/native-select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { useFiltros } from '@/hooks/use-filtros';
import AppLayout from '@/layouts/app-layout';
import { cn } from '@/lib/utils';
import { index } from '@/routes/audit-logs';
import type { BreadcrumbItem } from '@/types';

type Registro = {
    id: number;
    quando: string;
    usuario: string | null;
    event: string;
    event_label: string;
    description: string;
    registro: string | null;
    ip: string | null;
    changes: Record<string, unknown> | null;
};

type FiltrosAuditoria = {
    busca: string;
    evento: string;
    usuario: string;
    data: string;
};

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Auditoria', href: index() }];

const padrao: FiltrosAuditoria = {
    busca: '',
    evento: '',
    usuario: '',
    data: '',
};

const verde =
    'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-300';
const vermelho = 'bg-red-100 text-red-800 dark:bg-red-900/50 dark:text-red-300';
const roxo =
    'bg-violet-100 text-violet-800 dark:bg-violet-900/50 dark:text-violet-300';

const CORES: Record<string, string> = {
    login: verde,
    login_failed: vermelho,
    logout: 'bg-muted text-muted-foreground',
    created: 'bg-sky-100 text-sky-800 dark:bg-sky-900/50 dark:text-sky-300',
    updated:
        'bg-amber-100 text-amber-800 dark:bg-amber-900/50 dark:text-amber-300',
    deleted: vermelho,
    roles_changed: roxo,
    permissions_changed: roxo,
};

function Evento({ registro }: { registro: Registro }) {
    return (
        <Badge
            className={cn(
                'border-transparent',
                CORES[registro.event] ?? 'bg-muted text-muted-foreground',
            )}
        >
            {registro.event_label}
        </Badge>
    );
}

function Detalhes({ changes }: { changes: Record<string, unknown> }) {
    return (
        <pre className="overflow-x-auto rounded-md bg-muted p-3 text-xs leading-relaxed text-muted-foreground">
            {JSON.stringify(changes, null, 2)}
        </pre>
    );
}

export default function Auditoria({
    registros,
    filtros: iniciais,
    opcoes,
}: {
    registros: Paginado<Registro>;
    filtros: FiltrosAuditoria;
    opcoes: { eventos: Opcao[]; usuarios: Opcao[] };
}) {
    const [abertos, setAbertos] = useState<Set<number>>(new Set());
    const { filtros, definir, limpar, ativos } = useFiltros(
        index().url,
        iniciais,
        { apenas: ['registros'], padrao },
    );

    const alternar = (id: number) =>
        setAbertos((atuais) => {
            const novos = new Set(atuais);

            if (!novos.delete(id)) {
                novos.add(id);
            }

            return novos;
        });

    const BotaoDetalhes = ({ registro }: { registro: Registro }) =>
        registro.changes ? (
            <Button
                variant="ghost"
                size="sm"
                onClick={() => alternar(registro.id)}
                aria-expanded={abertos.has(registro.id)}
            >
                <ChevronDown
                    className={cn(
                        'transition-transform',
                        abertos.has(registro.id) && 'rotate-180',
                    )}
                />
                {abertos.has(registro.id) ? 'Ocultar' : 'Detalhes'}
            </Button>
        ) : null;

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Auditoria" />

            <div className="mx-auto w-full max-w-7xl space-y-4 p-4 pb-24 md:p-6">
                <Heading
                    title="Auditoria"
                    description="Quem fez o quê e quando: logins, criações, alterações e exclusões"
                />

                <Filtros
                    ativos={ativos(['evento', 'usuario', 'data'])}
                    onLimpar={limpar}
                    busca={
                        <CampoBusca
                            valor={filtros.busca}
                            onMudar={(busca) =>
                                definir({ busca }, { esperar: true })
                            }
                            placeholder="Texto da descrição..."
                        />
                    }
                >
                    <div className="grid gap-1.5 md:w-44">
                        <Label htmlFor="filtro-evento">Evento</Label>
                        <NativeSelect
                            id="filtro-evento"
                            vazio="Todos"
                            opcoes={opcoes.eventos}
                            value={filtros.evento}
                            onChange={(e) =>
                                definir({ evento: e.target.value })
                            }
                        />
                    </div>
                    <div className="grid gap-1.5 md:w-48">
                        <Label htmlFor="filtro-usuario">Usuário</Label>
                        <NativeSelect
                            id="filtro-usuario"
                            vazio="Todos"
                            opcoes={opcoes.usuarios}
                            value={filtros.usuario}
                            onChange={(e) =>
                                definir({ usuario: e.target.value })
                            }
                        />
                    </div>
                    <div className="grid gap-1.5 md:w-44">
                        <Label htmlFor="filtro-data">Data</Label>
                        <Input
                            id="filtro-data"
                            type="date"
                            value={filtros.data}
                            onChange={(e) => definir({ data: e.target.value })}
                        />
                    </div>
                </Filtros>

                {registros.data.length === 0 ? (
                    <ListaVazia
                        icone={ScrollText}
                        texto="Nenhum registro de auditoria encontrado."
                    />
                ) : (
                    <>
                        <Card className="hidden overflow-hidden py-0 lg:block">
                            <Table>
                                <TableHeader className="bg-muted/50">
                                    <TableRow>
                                        <TableHead className="w-40 pl-4">
                                            Data/hora
                                        </TableHead>
                                        <TableHead className="w-36">
                                            Usuário
                                        </TableHead>
                                        <TableHead className="w-36">
                                            Evento
                                        </TableHead>
                                        <TableHead>Descrição</TableHead>
                                        <TableHead className="w-36">
                                            Registro
                                        </TableHead>
                                        <TableHead className="w-28">
                                            IP
                                        </TableHead>
                                        <TableHead className="w-32 pr-4 text-right" />
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {registros.data.map((r) => (
                                        <Fragment key={r.id}>
                                            <TableRow>
                                                <TableCell className="pl-4 whitespace-nowrap tabular-nums">
                                                    {r.quando}
                                                </TableCell>
                                                <TableCell>
                                                    {r.usuario ?? '—'}
                                                </TableCell>
                                                <TableCell>
                                                    <Evento registro={r} />
                                                </TableCell>
                                                <TableCell className="whitespace-normal">
                                                    {r.description}
                                                </TableCell>
                                                <TableCell className="text-muted-foreground">
                                                    {r.registro ?? '—'}
                                                </TableCell>
                                                <TableCell className="text-muted-foreground tabular-nums">
                                                    {r.ip ?? '—'}
                                                </TableCell>
                                                <TableCell className="pr-4 text-right">
                                                    <BotaoDetalhes
                                                        registro={r}
                                                    />
                                                </TableCell>
                                            </TableRow>
                                            {r.changes && abertos.has(r.id) && (
                                                <TableRow className="hover:bg-transparent">
                                                    <TableCell
                                                        colSpan={7}
                                                        className="px-4"
                                                    >
                                                        <Detalhes
                                                            changes={r.changes}
                                                        />
                                                    </TableCell>
                                                </TableRow>
                                            )}
                                        </Fragment>
                                    ))}
                                </TableBody>
                            </Table>
                        </Card>

                        <ul className="grid gap-2 lg:hidden">
                            {registros.data.map((r) => (
                                <li key={r.id}>
                                    <Card className="gap-2 px-4 py-3">
                                        <div className="flex flex-wrap items-center gap-2 text-sm">
                                            <Evento registro={r} />
                                            <span className="text-muted-foreground tabular-nums">
                                                {r.quando}
                                            </span>
                                        </div>
                                        <p>{r.description}</p>
                                        <p className="text-sm text-muted-foreground">
                                            {[r.usuario, r.registro, r.ip]
                                                .filter(Boolean)
                                                .join(' · ') || '—'}
                                        </p>
                                        {r.changes && (
                                            <div className="-ml-2">
                                                <BotaoDetalhes registro={r} />
                                            </div>
                                        )}
                                        {r.changes && abertos.has(r.id) && (
                                            <Detalhes changes={r.changes} />
                                        )}
                                    </Card>
                                </li>
                            ))}
                        </ul>
                    </>
                )}

                <Paginacao pagina={registros} apenas={['registros']} />
            </div>
        </AppLayout>
    );
}
