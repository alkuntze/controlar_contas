import { Head, router } from '@inertiajs/react';
import { KeyRound, Plus } from 'lucide-react';
import { useState } from 'react';
import { AcoesCartao, AcoesTabela } from '@/components/acoes-linha';
import CabecalhoTela from '@/components/cabecalho-tela';
import Campo from '@/components/campo';
import CampoBusca from '@/components/campo-busca';
import Fab from '@/components/fab';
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
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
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
import { destroy, index, store, update } from '@/routes/permissions';
import type { BreadcrumbItem } from '@/types';

type Permissao = {
    id: number;
    name: string;
    /** Ex.: "Contas · Criar"; null quando o nome não segue o padrão ação_recurso. */
    rotulo: string | null;
    roles_count: number;
};

type FiltrosPermissoes = { busca: string; direcao: Direcao };

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Permissões', href: index() }];

const padrao: FiltrosPermissoes = { busca: '', direcao: 'asc' };

type Modal = { permissao: Permissao | null } | null;

const papeis = (n: number) => (n === 1 ? '1 papel' : `${n} papéis`);

export default function Permissoes({
    permissoes,
    filtros: iniciais,
}: {
    permissoes: Paginado<Permissao>;
    filtros: FiltrosPermissoes;
}) {
    const { pode } = usePermissoes();
    const [modal, setModal] = useState<Modal>(null);
    const { filtros, definir } = useFiltros(index().url, iniciais, {
        apenas: ['permissoes'],
        padrao,
    });

    const novo = pode('create_permissions')
        ? () => setModal({ permissao: null })
        : undefined;
    const editar = (permissao: Permissao) =>
        pode('update_permissions') ? () => setModal({ permissao }) : undefined;
    const excluir = (permissao: Permissao) =>
        pode('delete_permissions')
            ? async () => {
                  const ok = await confirmar({
                      titulo: `Excluir a permissão ${permissao.name}?`,
                      texto:
                          permissao.roles_count > 0
                              ? `Ela sai de ${papeis(permissao.roles_count)}. Telas que dependem dela ficam bloqueadas.`
                              : 'Nenhum papel usa esta permissão.',
                      botao: 'Excluir',
                      perigo: true,
                  });

                  if (ok) {
                      router.delete(destroy(permissao.id).url, {
                          preserveScroll: true,
                      });
                  }
              }
            : undefined;

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Permissões" />

            <div className="mx-auto w-full max-w-4xl space-y-4 p-4 pb-24 md:p-6">
                <CabecalhoTela
                    titulo="Permissões"
                    descricao="Ações que um papel pode liberar. O sistema confere o nome técnico."
                    rotuloNovo="Nova permissão"
                    onNovo={novo}
                />

                <div className="max-w-sm">
                    <CampoBusca
                        valor={filtros.busca}
                        onMudar={(busca) =>
                            definir({ busca }, { esperar: true })
                        }
                        placeholder="Nome técnico..."
                    />
                </div>

                {permissoes.data.length === 0 ? (
                    <ListaVazia
                        icone={KeyRound}
                        texto="Nenhuma permissão encontrada."
                    />
                ) : (
                    <>
                        <Card className="hidden overflow-hidden py-0 md:block">
                            <Table>
                                <TableHeader className="bg-muted/50">
                                    <TableRow>
                                        <TableHead className="pl-4">
                                            <Ordenavel
                                                coluna="name"
                                                rotulo="Nome técnico"
                                                ordem="name"
                                                direcao={filtros.direcao}
                                                onOrdenar={(_, direcao) =>
                                                    definir({ direcao })
                                                }
                                            />
                                        </TableHead>
                                        <TableHead>Significado</TableHead>
                                        <TableHead className="w-28">
                                            Papéis
                                        </TableHead>
                                        <TableHead className="w-48 pr-4 text-right">
                                            Ações
                                        </TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {permissoes.data.map((permissao) => (
                                        <TableRow key={permissao.id}>
                                            <TableCell className="pl-4 font-mono text-[13px]">
                                                {permissao.name}
                                            </TableCell>
                                            <TableCell className="text-muted-foreground">
                                                {permissao.rotulo ?? '—'}
                                            </TableCell>
                                            <TableCell className="tabular-nums">
                                                {permissao.roles_count}
                                            </TableCell>
                                            <TableCell className="pr-4">
                                                <AcoesTabela
                                                    nome={permissao.name}
                                                    onEditar={editar(permissao)}
                                                    onExcluir={excluir(
                                                        permissao,
                                                    )}
                                                />
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </Card>

                        <ul className="grid gap-2 md:hidden">
                            {permissoes.data.map((permissao) => (
                                <li key={permissao.id}>
                                    <Card className="flex-row items-center gap-3 px-4 py-3">
                                        <button
                                            type="button"
                                            disabled={!editar(permissao)}
                                            onClick={editar(permissao)}
                                            className="flex min-h-11 min-w-0 flex-1 flex-col items-start justify-center gap-1 text-left"
                                        >
                                            <span className="font-medium">
                                                {permissao.rotulo ??
                                                    permissao.name}
                                            </span>
                                            <span className="w-full truncate font-mono text-xs text-muted-foreground">
                                                {permissao.name} ·{' '}
                                                {papeis(permissao.roles_count)}
                                            </span>
                                        </button>
                                        <AcoesCartao
                                            nome={permissao.name}
                                            onEditar={editar(permissao)}
                                            onExcluir={excluir(permissao)}
                                        />
                                    </Card>
                                </li>
                            ))}
                        </ul>
                    </>
                )}

                <Paginacao pagina={permissoes} apenas={['permissoes']} />
            </div>

            {novo && (
                <Fab rotulo="Nova permissão" icone={Plus} onClick={novo} />
            )}

            <ModalFormulario
                aberto={modal !== null}
                onFechar={() => setModal(null)}
                titulo={
                    modal?.permissao ? 'Editar permissão' : 'Nova permissão'
                }
                descricao="Use o padrão ação_recurso, como create_accounts. Mudar o nome de uma permissão em uso pode bloquear telas."
            >
                {modal && (
                    <Formulario
                        key={modal.permissao?.id ?? 'nova'}
                        {...(modal.permissao
                            ? update.form(modal.permissao.id)
                            : store.form())}
                        legenda={false}
                        options={{ preserveScroll: true }}
                        onSuccess={() => setModal(null)}
                        className="flex min-h-0 flex-1 flex-col"
                    >
                        {({ processing, errors }) => (
                            <>
                                <CorpoModal>
                                    <Campo
                                        id="name"
                                        rotulo="Nome técnico"
                                        erro={errors.name}
                                    >
                                        <Input
                                            id="name"
                                            name="name"
                                            defaultValue={
                                                modal.permissao?.name ?? ''
                                            }
                                            required
                                            maxLength={255}
                                            autoFocus
                                            autoComplete="off"
                                            autoCapitalize="none"
                                            spellCheck={false}
                                            className="font-mono"
                                            placeholder="Ex.: create_accounts"
                                        />
                                    </Campo>
                                </CorpoModal>
                                <AcoesModal>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={() => setModal(null)}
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
        </AppLayout>
    );
}
