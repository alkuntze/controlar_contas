import { Head, router } from '@inertiajs/react';
import { FolderTree, Plus } from 'lucide-react';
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
import { destroy, index, store, update } from '@/routes/categories';
import type { BreadcrumbItem } from '@/types';

type Categoria = {
    id: number;
    name: string;
    parent_id: number | null;
    parent_name: string | null;
    active: boolean;
};

type FiltrosCategorias = {
    busca: string;
    pai: string;
    ativo: string;
    ordem: string;
    direcao: Direcao;
};

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Categorias', href: index() }];

const padrao: FiltrosCategorias = {
    busca: '',
    pai: '',
    ativo: '',
    ordem: 'name',
    direcao: 'asc',
};

/** Modal aberto: nova categoria (null) ou a categoria sendo editada. */
type Modal = { categoria: Categoria | null } | null;

export default function Categorias({
    categorias,
    filtros: iniciais,
    opcoesPai,
}: {
    categorias: Paginado<Categoria>;
    filtros: FiltrosCategorias;
    opcoesPai: Opcao[];
}) {
    const { pode } = usePermissoes();
    const [modal, setModal] = useState<Modal>(null);
    const { filtros, definir, limpar, ativos } = useFiltros(
        index().url,
        iniciais,
        { apenas: ['categorias'], padrao },
    );

    const ordenar = (ordem: string, direcao: Direcao) =>
        definir({ ordem, direcao });

    const novo = pode('create_categories')
        ? () => setModal({ categoria: null })
        : undefined;
    const editar = (categoria: Categoria) =>
        pode('update_categories') ? () => setModal({ categoria }) : undefined;
    const excluir = (categoria: Categoria) =>
        pode('delete_categories')
            ? async () => {
                  const ok = await confirmar({
                      titulo: `Excluir a categoria ${categoria.name}?`,
                      texto: 'Ela some das listas e dos cadastros. Os lançamentos já feitos com ela continuam registrados.',
                      botao: 'Excluir',
                      perigo: true,
                  });

                  if (ok) {
                      router.delete(destroy(categoria.id).url, {
                          preserveScroll: true,
                      });
                  }
              }
            : undefined;

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Categorias" />

            <div className="mx-auto w-full max-w-5xl space-y-4 p-4 pb-24 md:p-6">
                <CabecalhoTela
                    titulo="Categorias"
                    descricao="Agrupam os lançamentos e as contas recorrentes; podem ter uma categoria pai"
                    rotuloNovo="Nova categoria"
                    onNovo={novo}
                />

                <Filtros
                    ativos={ativos(['pai', 'ativo'])}
                    onLimpar={limpar}
                    busca={
                        <CampoBusca
                            valor={filtros.busca}
                            onMudar={(busca) =>
                                definir({ busca }, { esperar: true })
                            }
                            placeholder="Nome..."
                        />
                    }
                >
                    <div className="grid gap-1.5 md:w-56">
                        <Label htmlFor="filtro-pai">Categoria pai</Label>
                        <NativeSelect
                            id="filtro-pai"
                            vazio="Todas"
                            opcoes={opcoesPai}
                            value={filtros.pai}
                            onChange={(e) => definir({ pai: e.target.value })}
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

                {categorias.data.length === 0 ? (
                    <ListaVazia
                        icone={FolderTree}
                        texto="Nenhuma categoria encontrada."
                    />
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
                                        <TableHead className="w-56">
                                            Categoria pai
                                        </TableHead>
                                        <TableHead className="w-32">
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
                                    {categorias.data.map((categoria) => (
                                        <TableRow key={categoria.id}>
                                            <TableCell className="pl-4 font-medium">
                                                {categoria.name}
                                            </TableCell>
                                            <TableCell className="text-muted-foreground">
                                                {categoria.parent_name ?? '—'}
                                            </TableCell>
                                            <TableCell>
                                                <SituacaoBadge
                                                    ativa={categoria.active}
                                                />
                                            </TableCell>
                                            <TableCell className="pr-4">
                                                <AcoesTabela
                                                    nome={categoria.name}
                                                    onEditar={editar(categoria)}
                                                    onExcluir={excluir(
                                                        categoria,
                                                    )}
                                                />
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </Card>

                        {/* Celular: cartões */}
                        <ul className="grid gap-2 md:hidden">
                            {categorias.data.map((categoria) => (
                                <li key={categoria.id}>
                                    <Card className="flex-row items-center gap-3 px-4 py-3">
                                        <button
                                            type="button"
                                            disabled={!editar(categoria)}
                                            onClick={editar(categoria)}
                                            className="flex min-h-11 min-w-0 flex-1 flex-col items-start justify-center gap-1 text-left"
                                        >
                                            <span className="font-medium">
                                                {categoria.name}
                                            </span>
                                            {categoria.parent_name && (
                                                <span className="truncate text-sm text-muted-foreground">
                                                    em {categoria.parent_name}
                                                </span>
                                            )}
                                            <SituacaoBadge
                                                ativa={categoria.active}
                                            />
                                        </button>
                                        <AcoesCartao
                                            nome={categoria.name}
                                            onEditar={editar(categoria)}
                                            onExcluir={excluir(categoria)}
                                        />
                                    </Card>
                                </li>
                            ))}
                        </ul>
                    </>
                )}

                <Paginacao pagina={categorias} apenas={['categorias']} />
            </div>

            {novo && (
                <Fab rotulo="Nova categoria" icone={Plus} onClick={novo} />
            )}

            <FormCategoria
                modal={modal}
                opcoesPai={opcoesPai}
                onFechar={() => setModal(null)}
            />
        </AppLayout>
    );
}

function FormCategoria({
    modal,
    opcoesPai,
    onFechar,
}: {
    modal: Modal;
    opcoesPai: Opcao[];
    onFechar: () => void;
}) {
    const categoria = modal?.categoria ?? null;
    const rota = categoria ? update.form(categoria.id) : store.form();
    // Uma categoria não pode ser pai de si mesma.
    const pais = opcoesPai.filter((o) => o.value !== categoria?.id);

    return (
        <ModalFormulario
            aberto={modal !== null}
            onFechar={onFechar}
            titulo={categoria ? 'Editar categoria' : 'Nova categoria'}
        >
            {modal && (
                <Formulario
                    key={categoria?.id ?? 'nova'}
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
                                        defaultValue={categoria?.name ?? ''}
                                        required
                                        maxLength={255}
                                        autoFocus
                                        autoComplete="off"
                                    />
                                    <InputError message={errors.name} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="parent_id">
                                        Categoria pai
                                    </Label>
                                    <NativeSelect
                                        id="parent_id"
                                        name="parent_id"
                                        vazio="— Nenhuma —"
                                        opcoes={pais}
                                        defaultValue={
                                            categoria?.parent_id ?? ''
                                        }
                                    />
                                    <InputError message={errors.parent_id} />
                                </div>

                                <CampoAtivo
                                    inicial={categoria?.active ?? true}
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
