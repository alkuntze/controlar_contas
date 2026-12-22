import { Head, router } from '@inertiajs/react';
import { Plus, Users } from 'lucide-react';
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

    const novo = pode('create_people')
        ? () => setModal({ pessoa: null })
        : undefined;
    const editar = (pessoa: Pessoa) =>
        pode('update_people') ? () => setModal({ pessoa }) : undefined;
    const excluir = (pessoa: Pessoa) =>
        pode('delete_people')
            ? async () => {
                  const ok = await confirmar({
                      titulo: `Excluir ${pessoa.name}?`,
                      texto: 'Os lançamentos e contas recorrentes dela ficam sem pessoa.',
                      botao: 'Excluir',
                      perigo: true,
                  });

                  if (ok) {
                      router.delete(destroy(pessoa.id).url, {
                          preserveScroll: true,
                      });
                  }
              }
            : undefined;

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Pessoas" />

            <div className="mx-auto w-full max-w-5xl space-y-4 p-4 pb-24 md:p-6">
                <CabecalhoTela
                    titulo="Pessoas"
                    descricao="Quem aparece nos lançamentos e nas contas recorrentes"
                    rotuloNovo="Nova pessoa"
                    onNovo={novo}
                />

                <Filtros
                    ativos={ativos(['ativo'])}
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
                    <ListaVazia
                        icone={Users}
                        texto="Nenhuma pessoa encontrada."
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
                                                <SituacaoBadge
                                                    ativa={pessoa.active}
                                                />
                                            </TableCell>
                                            <TableCell className="pr-4">
                                                <AcoesTabela
                                                    nome={pessoa.name}
                                                    onEditar={editar(pessoa)}
                                                    onExcluir={excluir(pessoa)}
                                                />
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
                                            disabled={!editar(pessoa)}
                                            onClick={editar(pessoa)}
                                            className="flex min-h-11 flex-1 flex-col items-start justify-center gap-1 text-left"
                                        >
                                            <span className="font-medium">
                                                {pessoa.name}
                                            </span>
                                            <SituacaoBadge
                                                ativa={pessoa.active}
                                            />
                                        </button>
                                        <AcoesCartao
                                            nome={pessoa.name}
                                            onEditar={editar(pessoa)}
                                            onExcluir={excluir(pessoa)}
                                        />
                                    </Card>
                                </li>
                            ))}
                        </ul>
                    </>
                )}

                <Paginacao pagina={pessoas} apenas={['pessoas']} />
            </div>

            {novo && <Fab rotulo="Nova pessoa" icone={Plus} onClick={novo} />}

            <FormPessoa modal={modal} onFechar={() => setModal(null)} />
        </AppLayout>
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

                                <CampoAtivo
                                    inicial={pessoa?.active ?? true}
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
