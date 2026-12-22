import { Head, router } from '@inertiajs/react';
import {
    EllipsisVertical,
    Pencil,
    Plus,
    Search,
    Trash2,
    Users,
} from 'lucide-react';
import { useState } from 'react';
import Fab from '@/components/fab';
import Filtros from '@/components/filtros';
import Formulario from '@/components/formulario';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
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
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { Spinner } from '@/components/ui/spinner';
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
import { destroy, index, store, update } from '@/routes/people';
import type { BreadcrumbItem } from '@/types';

type Pessoa = { id: number; name: string; active: boolean };

type FiltrosPessoas = {
    busca: string;
    ativo: string;
    ordem: string;
    direcao: Direcao;
};

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Pessoas', href: index() }];

const padrao: FiltrosPessoas = {
    busca: '',
    ativo: '',
    ordem: 'name',
    direcao: 'asc',
};

/** Modal aberto: nova pessoa (null) ou a pessoa sendo editada. */
type Modal = { pessoa: Pessoa | null } | null;

export default function Pessoas({
    pessoas,
    filtros: iniciais,
}: {
    pessoas: Paginado<Pessoa>;
    filtros: FiltrosPessoas;
}) {
    const { pode } = usePermissoes();
    const [modal, setModal] = useState<Modal>(null);
    const { filtros, definir, limpar, ativos } = useFiltros(
        index().url,
        iniciais,
        { apenas: ['pessoas'], padrao },
    );

    const ordenar = (ordem: string, direcao: Direcao) =>
        definir({ ordem, direcao });

    const excluir = async (pessoa: Pessoa) => {
        const ok = await confirmar({
            titulo: `Excluir ${pessoa.name}?`,
            texto: 'Os lançamentos e contas recorrentes dela ficam sem pessoa.',
            botao: 'Excluir',
            perigo: true,
        });

        if (ok) {
            router.delete(destroy(pessoa.id).url, { preserveScroll: true });
        }
    };

    const podeEditar = pode('update_people');
    const podeExcluir = pode('delete_people');

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Pessoas" />

            <div className="mx-auto w-full max-w-5xl space-y-4 p-4 pb-24 md:p-6">
                <div className="flex items-start justify-between gap-4">
                    <Heading
                        title="Pessoas"
                        description="Quem aparece nos lançamentos e nas contas recorrentes"
                    />
                    {pode('create_people') && (
                        <Button
                            className="hidden md:inline-flex"
                            onClick={() => setModal({ pessoa: null })}
                        >
                            <Plus />
                            Nova pessoa
                        </Button>
                    )}
                </div>

                <Filtros
                    ativos={ativos(['ativo'])}
                    onLimpar={limpar}
                    busca={
                        <div className="grid gap-1.5">
                            <Label htmlFor="busca" className="max-md:sr-only">
                                Buscar
                            </Label>
                            <div className="relative">
                                <Search className="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground" />
                                <Input
                                    id="busca"
                                    type="search"
                                    value={filtros.busca}
                                    onChange={(e) =>
                                        definir(
                                            { busca: e.target.value },
                                            { esperar: true },
                                        )
                                    }
                                    placeholder="Nome..."
                                    className="pl-8"
                                />
                            </div>
                        </div>
                    }
                >
                    <div className="grid gap-1.5 md:w-40">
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
                                { value: 'name-asc', label: 'Nome (A a Z)' },
                                { value: 'name-desc', label: 'Nome (Z a A)' },
                                {
                                    value: 'active-desc',
                                    label: 'Ativas primeiro',
                                },
                                {
                                    value: 'active-asc',
                                    label: 'Inativas primeiro',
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
                </Filtros>

                {pessoas.data.length === 0 ? (
                    <Card className="flex flex-col items-center gap-2 py-12 text-center text-muted-foreground">
                        <Users className="size-8 opacity-40" />
                        <p>Nenhuma pessoa encontrada.</p>
                    </Card>
                ) : (
                    <>
                        {/* Computador: tabela */}
                        <Card className="hidden overflow-hidden py-0 md:block">
                            <Table>
                                <TableHeader className="bg-muted/50">
                                    <TableRow>
                                        <TableHead className="pl-4">
                                            <Ordenavel
                                                coluna="name"
                                                rotulo="Nome"
                                                ordem={filtros.ordem}
                                                direcao={filtros.direcao}
                                                onOrdenar={ordenar}
                                            />
                                        </TableHead>
                                        <TableHead className="w-40">
                                            <Ordenavel
                                                coluna="active"
                                                rotulo="Situação"
                                                ordem={filtros.ordem}
                                                direcao={filtros.direcao}
                                                onOrdenar={ordenar}
                                            />
                                        </TableHead>
                                        <TableHead className="w-48 pr-4 text-right">
                                            Ações
                                        </TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {pessoas.data.map((pessoa) => (
                                        <TableRow key={pessoa.id}>
                                            <TableCell className="pl-4 font-medium">
                                                {pessoa.name}
                                            </TableCell>
                                            <TableCell>
                                                <Situacao
                                                    ativa={pessoa.active}
                                                />
                                            </TableCell>
                                            <TableCell className="pr-4 text-right">
                                                <div className="flex justify-end gap-1">
                                                    {podeEditar && (
                                                        <Button
                                                            variant="ghost"
                                                            size="sm"
                                                            onClick={() =>
                                                                setModal({
                                                                    pessoa,
                                                                })
                                                            }
                                                        >
                                                            <Pencil />
                                                            Editar
                                                        </Button>
                                                    )}
                                                    {podeExcluir && (
                                                        <Button
                                                            variant="ghost"
                                                            size="sm"
                                                            className="text-destructive hover:text-destructive"
                                                            onClick={() =>
                                                                excluir(pessoa)
                                                            }
                                                        >
                                                            <Trash2 />
                                                            Excluir
                                                        </Button>
                                                    )}
                                                </div>
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </Card>

                        {/* Celular: cartões */}
                        <ul className="grid gap-2 md:hidden">
                            {pessoas.data.map((pessoa) => (
                                <li key={pessoa.id}>
                                    <Card className="flex-row items-center gap-3 px-4 py-3">
                                        <button
                                            type="button"
                                            disabled={!podeEditar}
                                            onClick={() => setModal({ pessoa })}
                                            className="flex min-h-11 flex-1 flex-col items-start justify-center gap-1 text-left"
                                        >
                                            <span className="font-medium">
                                                {pessoa.name}
                                            </span>
                                            <Situacao ativa={pessoa.active} />
                                        </button>
                                        {(podeEditar || podeExcluir) && (
                                            <DropdownMenu>
                                                <DropdownMenuTrigger asChild>
                                                    <Button
                                                        variant="ghost"
                                                        size="icon"
                                                        className="size-11"
                                                        aria-label={`Ações de ${pessoa.name}`}
                                                    >
                                                        <EllipsisVertical />
                                                    </Button>
                                                </DropdownMenuTrigger>
                                                <DropdownMenuContent align="end">
                                                    {podeEditar && (
                                                        <DropdownMenuItem
                                                            onSelect={() =>
                                                                setModal({
                                                                    pessoa,
                                                                })
                                                            }
                                                        >
                                                            <Pencil />
                                                            Editar
                                                        </DropdownMenuItem>
                                                    )}
                                                    {podeExcluir && (
                                                        <DropdownMenuItem
                                                            variant="destructive"
                                                            onSelect={() =>
                                                                excluir(pessoa)
                                                            }
                                                        >
                                                            <Trash2 />
                                                            Excluir
                                                        </DropdownMenuItem>
                                                    )}
                                                </DropdownMenuContent>
                                            </DropdownMenu>
                                        )}
                                    </Card>
                                </li>
                            ))}
                        </ul>
                    </>
                )}

                <Paginacao pagina={pessoas} apenas={['pessoas']} />
            </div>

            {pode('create_people') && (
                <Fab
                    rotulo="Nova pessoa"
                    icone={Plus}
                    onClick={() => setModal({ pessoa: null })}
                />
            )}

            <FormPessoa modal={modal} onFechar={() => setModal(null)} />
        </AppLayout>
    );
}

function Situacao({ ativa }: { ativa: boolean }) {
    return ativa ? (
        <Badge className="border-transparent bg-emerald-100 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-300">
            Ativa
        </Badge>
    ) : (
        <Badge variant="secondary">Inativa</Badge>
    );
}

function FormPessoa({
    modal,
    onFechar,
}: {
    modal: Modal;
    onFechar: () => void;
}) {
    const pessoa = modal?.pessoa ?? null;
    const [ativa, setAtiva] = useState(true);

    // Ao abrir o modal, a caixa "Ativa" começa com o valor da pessoa (ou marcada, se for nova).
    const [abertoPara, setAbertoPara] = useState<Modal>(null);

    if (modal !== abertoPara) {
        setAbertoPara(modal);
        setAtiva(pessoa?.active ?? true);
    }

    const rota = pessoa ? update.form(pessoa.id) : store.form();

    return (
        <ModalFormulario
            aberto={modal !== null}
            onFechar={onFechar}
            titulo={pessoa ? 'Editar pessoa' : 'Nova pessoa'}
        >
            {modal && (
                <Formulario
                    key={pessoa?.id ?? 'nova'}
                    {...rota}
                    legenda={false}
                    options={{ preserveScroll: true }}
                    onSuccess={onFechar}
                    className="flex min-h-0 flex-1 flex-col"
                >
                    {({ processing, errors }) => (
                        <>
                            <CorpoModal>
                                <div className="grid gap-2">
                                    <Label htmlFor="name">Nome</Label>
                                    <Input
                                        id="name"
                                        name="name"
                                        defaultValue={pessoa?.name ?? ''}
                                        required
                                        maxLength={255}
                                        autoFocus
                                        autoComplete="off"
                                    />
                                    <InputError message={errors.name} />
                                </div>

                                <div className="flex items-center gap-3">
                                    <input
                                        type="hidden"
                                        name="active"
                                        value={ativa ? '1' : '0'}
                                    />
                                    <Checkbox
                                        id="active"
                                        checked={ativa}
                                        onCheckedChange={(v) =>
                                            setAtiva(v === true)
                                        }
                                        className="size-5"
                                    />
                                    <Label htmlFor="active">
                                        Ativa (aparece nos cadastros de
                                        lançamento)
                                    </Label>
                                </div>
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
