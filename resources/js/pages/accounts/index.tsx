import { Head, router } from '@inertiajs/react';
import { Plus, Wallet } from 'lucide-react';
import { useState } from 'react';
import { AcoesCartao, AcoesTabela } from '@/components/acoes-linha';
import CabecalhoTela from '@/components/cabecalho-tela';
import CampoAtivo from '@/components/campo-ativo';
import CampoBusca from '@/components/campo-busca';
import Fab from '@/components/fab';
import Filtros from '@/components/filtros';
import Formulario from '@/components/formulario';
import InputError from '@/components/input-error';
import ListaVazia from '@/components/lista-vazia';
import ModalFormulario, {
    AcoesModal,
    CorpoModal,
} from '@/components/modal-formulario';
import Ordenavel from '@/components/ordenavel';
import type { Direcao } from '@/components/ordenavel';
import Paginacao from '@/components/paginacao';
import type { Paginado } from '@/components/paginacao';
import SituacaoBadge from '@/components/situacao-badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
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
import { useFiltros } from '@/hooks/use-filtros';
import { usePermissoes } from '@/hooks/use-permissoes';
import AppLayout from '@/layouts/app-layout';
import { confirmar } from '@/lib/alertas';
import { destroy, index, store, update } from '@/routes/accounts';
import type { BreadcrumbItem } from '@/types';

type Conta = {
    id: number;
    name: string;
    type: string;
    type_label: string;
    institution: string | null;
    active: boolean;
};

type FiltrosContas = {
    busca: string;
    tipo: string;
    ativo: string;
    ordem: string;
    direcao: Direcao;
};

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Contas', href: index() }];

const padrao: FiltrosContas = {
    busca: '',
    tipo: '',
    ativo: '',
    ordem: 'name',
    direcao: 'asc',
};

/** Modal aberto: nova conta (null) ou a conta sendo editada. */
type Modal = { conta: Conta | null } | null;

export default function Contas({
    contas,
    filtros: iniciais,
    tipos,
}: {
    contas: Paginado<Conta>;
    filtros: FiltrosContas;
    tipos: Opcao[];
}) {
    const { pode } = usePermissoes();
    const [modal, setModal] = useState<Modal>(null);
    const { filtros, definir, limpar, ativos } = useFiltros(
        index().url,
        iniciais,
        { apenas: ['contas'], padrao },
    );

    const ordenar = (ordem: string, direcao: Direcao) =>
        definir({ ordem, direcao });

    const novo = pode('create_accounts')
        ? () => setModal({ conta: null })
        : undefined;
    const editar = (conta: Conta) =>
        pode('update_accounts') ? () => setModal({ conta }) : undefined;
    const excluir = (conta: Conta) =>
        pode('delete_accounts')
            ? async () => {
                  const ok = await confirmar({
                      titulo: `Excluir a conta ${conta.name}?`,
                      texto: 'Ela some das listas e dos cadastros. Os lançamentos já feitos nela continuam registrados.',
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

    const colunas: { coluna: string; rotulo: string; classe?: string }[] = [
        { coluna: 'name', rotulo: 'Nome', classe: 'pl-4' },
        { coluna: 'type', rotulo: 'Tipo', classe: 'w-44' },
        { coluna: 'institution', rotulo: 'Instituição', classe: 'w-48' },
        { coluna: 'active', rotulo: 'Situação', classe: 'w-32' },
    ];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Contas" />

            <div className="mx-auto w-full max-w-6xl space-y-4 p-4 pb-24 md:p-6">
                <CabecalhoTela
                    titulo="Contas"
                    descricao="Contas bancárias, cartões, vales e dinheiro de onde saem e entram os valores"
                    rotuloNovo="Nova conta"
                    onNovo={novo}
                />

                <Filtros
                    ativos={ativos(['tipo', 'ativo'])}
                    onLimpar={limpar}
                    busca={
                        <CampoBusca
                            valor={filtros.busca}
                            onMudar={(busca) =>
                                definir({ busca }, { esperar: true })
                            }
                            placeholder="Nome ou instituição..."
                        />
                    }
                >
                    <div className="grid gap-1.5 md:w-48">
                        <Label htmlFor="filtro-tipo">Tipo</Label>
                        <NativeSelect
                            id="filtro-tipo"
                            vazio="Todos"
                            opcoes={tipos}
                            value={filtros.tipo}
                            onChange={(e) => definir({ tipo: e.target.value })}
                        />
                    </div>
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
                                { value: 'type-asc', label: 'Tipo' },
                                {
                                    value: 'institution-asc',
                                    label: 'Instituição',
                                },
                                {
                                    value: 'active-desc',
                                    label: 'Ativas primeiro',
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

                {contas.data.length === 0 ? (
                    <ListaVazia
                        icone={Wallet}
                        texto="Nenhuma conta encontrada."
                    />
                ) : (
                    <>
                        {/* Computador: tabela */}
                        <Card className="hidden overflow-hidden py-0 md:block">
                            <Table>
                                <TableHeader className="bg-muted/50">
                                    <TableRow>
                                        {colunas.map((c) => (
                                            <TableHead
                                                key={c.coluna}
                                                className={c.classe}
                                            >
                                                <Ordenavel
                                                    coluna={c.coluna}
                                                    rotulo={c.rotulo}
                                                    ordem={filtros.ordem}
                                                    direcao={filtros.direcao}
                                                    onOrdenar={ordenar}
                                                />
                                            </TableHead>
                                        ))}
                                        <TableHead className="w-48 pr-4 text-right">
                                            Ações
                                        </TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {contas.data.map((conta) => (
                                        <TableRow key={conta.id}>
                                            <TableCell className="pl-4 font-medium">
                                                {conta.name}
                                            </TableCell>
                                            <TableCell>
                                                {conta.type_label}
                                            </TableCell>
                                            <TableCell className="text-muted-foreground">
                                                {conta.institution ?? '—'}
                                            </TableCell>
                                            <TableCell>
                                                <SituacaoBadge
                                                    ativa={conta.active}
                                                />
                                            </TableCell>
                                            <TableCell className="pr-4">
                                                <AcoesTabela
                                                    nome={conta.name}
                                                    onEditar={editar(conta)}
                                                    onExcluir={excluir(conta)}
                                                />
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </Card>

                        {/* Celular: cartões */}
                        <ul className="grid gap-2 md:hidden">
                            {contas.data.map((conta) => (
                                <li key={conta.id}>
                                    <Card className="flex-row items-center gap-3 px-4 py-3">
                                        <button
                                            type="button"
                                            disabled={!editar(conta)}
                                            onClick={editar(conta)}
                                            className="flex min-h-11 min-w-0 flex-1 flex-col items-start justify-center gap-1 text-left"
                                        >
                                            <span className="font-medium">
                                                {conta.name}
                                            </span>
                                            <span className="truncate text-sm text-muted-foreground">
                                                {conta.type_label}
                                                {conta.institution &&
                                                    ` · ${conta.institution}`}
                                            </span>
                                            <SituacaoBadge
                                                ativa={conta.active}
                                            />
                                        </button>
                                        <AcoesCartao
                                            nome={conta.name}
                                            onEditar={editar(conta)}
                                            onExcluir={excluir(conta)}
                                        />
                                    </Card>
                                </li>
                            ))}
                        </ul>
                    </>
                )}

                <Paginacao pagina={contas} apenas={['contas']} />
            </div>

            {novo && <Fab rotulo="Nova conta" icone={Plus} onClick={novo} />}

            <FormConta
                modal={modal}
                tipos={tipos}
                onFechar={() => setModal(null)}
            />
        </AppLayout>
    );
}

function FormConta({
    modal,
    tipos,
    onFechar,
}: {
    modal: Modal;
    tipos: Opcao[];
    onFechar: () => void;
}) {
    const conta = modal?.conta ?? null;
    const rota = conta ? update.form(conta.id) : store.form();

    return (
        <ModalFormulario
            aberto={modal !== null}
            onFechar={onFechar}
            titulo={conta ? 'Editar conta' : 'Nova conta'}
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
                                <div className="grid gap-2">
                                    <Label htmlFor="name">Nome</Label>
                                    <Input
                                        id="name"
                                        name="name"
                                        defaultValue={conta?.name ?? ''}
                                        required
                                        maxLength={255}
                                        autoFocus
                                        autoComplete="off"
                                        placeholder="Ex.: BB Corrente"
                                    />
                                    <InputError message={errors.name} />
                                </div>

                                <div className="grid gap-4 sm:grid-cols-2">
                                    <div className="grid gap-2">
                                        <Label htmlFor="type">Tipo</Label>
                                        <NativeSelect
                                            id="type"
                                            name="type"
                                            opcoes={tipos}
                                            defaultValue={
                                                conta?.type ?? 'checking'
                                            }
                                            required
                                        />
                                        <InputError message={errors.type} />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="institution">
                                            Instituição
                                        </Label>
                                        <Input
                                            id="institution"
                                            name="institution"
                                            defaultValue={
                                                conta?.institution ?? ''
                                            }
                                            maxLength={255}
                                            autoComplete="off"
                                            placeholder="Ex.: Banco do Brasil"
                                        />
                                        <InputError
                                            message={errors.institution}
                                        />
                                    </div>
                                </div>

                                <CampoAtivo
                                    inicial={conta?.active ?? true}
                                    rotulo="Ativa (aparece nos cadastros de lançamento)"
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
