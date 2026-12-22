import { Head, router } from '@inertiajs/react';
import { Plus, ShieldCheck } from 'lucide-react';
import { useState } from 'react';
import { AcoesCartao, AcoesTabela } from '@/components/acoes-linha';
import CabecalhoTela from '@/components/cabecalho-tela';
import Campo from '@/components/campo';
import CampoBusca from '@/components/campo-busca';
import Fab from '@/components/fab';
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
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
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
import { destroy, index, store, update } from '@/routes/roles';
import type { BreadcrumbItem } from '@/types';

type Papel = {
    id: number;
    name: string;
    permissions: string[];
    users_count: number;
};

/** Permissões de um recurso (ex.: Contas: Listar, Ver, Criar, Editar, Excluir). */
type Grupo = {
    recurso: string;
    rotulo: string;
    permissoes: { name: string; acao: string }[];
};

type FiltrosPapeis = { busca: string; direcao: Direcao };

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Papéis', href: index() }];

const padrao: FiltrosPapeis = { busca: '', direcao: 'asc' };

type Modal = { papel: Papel | null } | null;

const plural = (n: number, um: string, varios: string) =>
    `${n} ${n === 1 ? um : varios}`;

export default function Papeis({
    papeis,
    filtros: iniciais,
    grupos,
}: {
    papeis: Paginado<Papel>;
    filtros: FiltrosPapeis;
    grupos: Grupo[];
}) {
    const { pode } = usePermissoes();
    const [modal, setModal] = useState<Modal>(null);
    const { filtros, definir } = useFiltros(index().url, iniciais, {
        apenas: ['papeis'],
        padrao,
    });

    const novo = pode('create_roles')
        ? () => setModal({ papel: null })
        : undefined;
    const editar = (papel: Papel) =>
        pode('update_roles') ? () => setModal({ papel }) : undefined;
    const excluir = (papel: Papel) =>
        pode('delete_roles')
            ? async () => {
                  const ok = await confirmar({
                      titulo: `Excluir o papel ${papel.name}?`,
                      texto:
                          papel.users_count > 0
                              ? `${plural(papel.users_count, 'usuário perde', 'usuários perdem')} as permissões deste papel.`
                              : 'Nenhum usuário tem este papel.',
                      botao: 'Excluir',
                      perigo: true,
                  });

                  if (ok) {
                      router.delete(destroy(papel.id).url, {
                          preserveScroll: true,
                      });
                  }
              }
            : undefined;

    const resumo = (papel: Papel) =>
        `${plural(papel.permissions.length, 'permissão', 'permissões')} · ${plural(papel.users_count, 'usuário', 'usuários')}`;

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Papéis" />

            <div className="mx-auto w-full max-w-4xl space-y-4 p-4 pb-24 md:p-6">
                <CabecalhoTela
                    titulo="Papéis"
                    descricao="Grupos de permissões dados aos usuários"
                    rotuloNovo="Novo papel"
                    onNovo={novo}
                />

                <div className="max-w-sm">
                    <CampoBusca
                        valor={filtros.busca}
                        onMudar={(busca) =>
                            definir({ busca }, { esperar: true })
                        }
                        placeholder="Nome do papel..."
                    />
                </div>

                {papeis.data.length === 0 ? (
                    <ListaVazia
                        icone={ShieldCheck}
                        texto="Nenhum papel encontrado."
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
                                                rotulo="Nome"
                                                ordem="name"
                                                direcao={filtros.direcao}
                                                onOrdenar={(_, direcao) =>
                                                    definir({ direcao })
                                                }
                                            />
                                        </TableHead>
                                        <TableHead className="w-32">
                                            Permissões
                                        </TableHead>
                                        <TableHead className="w-32">
                                            Usuários
                                        </TableHead>
                                        <TableHead className="w-48 pr-4 text-right">
                                            Ações
                                        </TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {papeis.data.map((papel) => (
                                        <TableRow key={papel.id}>
                                            <TableCell className="pl-4 font-medium">
                                                {papel.name}
                                            </TableCell>
                                            <TableCell className="tabular-nums">
                                                {papel.permissions.length}
                                            </TableCell>
                                            <TableCell className="tabular-nums">
                                                {papel.users_count}
                                            </TableCell>
                                            <TableCell className="pr-4">
                                                <AcoesTabela
                                                    nome={papel.name}
                                                    onEditar={editar(papel)}
                                                    onExcluir={excluir(papel)}
                                                />
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </Card>

                        <ul className="grid gap-2 md:hidden">
                            {papeis.data.map((papel) => (
                                <li key={papel.id}>
                                    <Card className="flex-row items-center gap-3 px-4 py-3">
                                        <button
                                            type="button"
                                            disabled={!editar(papel)}
                                            onClick={editar(papel)}
                                            className="flex min-h-11 min-w-0 flex-1 flex-col items-start justify-center gap-1 text-left"
                                        >
                                            <span className="font-medium">
                                                {papel.name}
                                            </span>
                                            <span className="text-sm text-muted-foreground">
                                                {resumo(papel)}
                                            </span>
                                        </button>
                                        <AcoesCartao
                                            nome={papel.name}
                                            onEditar={editar(papel)}
                                            onExcluir={excluir(papel)}
                                        />
                                    </Card>
                                </li>
                            ))}
                        </ul>
                    </>
                )}

                <Paginacao pagina={papeis} apenas={['papeis']} />
            </div>

            {novo && <Fab rotulo="Novo papel" icone={Plus} onClick={novo} />}

            <ModalFormulario
                aberto={modal !== null}
                onFechar={() => setModal(null)}
                titulo={modal?.papel ? 'Editar papel' : 'Novo papel'}
            >
                {modal && (
                    <FormPapel
                        key={modal.papel?.id ?? 'novo'}
                        papel={modal.papel}
                        grupos={grupos}
                        onFechar={() => setModal(null)}
                    />
                )}
            </ModalFormulario>
        </AppLayout>
    );
}

function FormPapel({
    papel,
    grupos,
    onFechar,
}: {
    papel: Papel | null;
    grupos: Grupo[];
    onFechar: () => void;
}) {
    const [marcadas, setMarcadas] = useState<Set<string>>(
        new Set(papel?.permissions ?? []),
    );
    const rota = papel ? update.form(papel.id) : store.form();
    const todas = grupos.flatMap((g) => g.permissoes.map((p) => p.name));

    const marcar = (nomes: string[], sim: boolean) =>
        setMarcadas((atuais) => {
            const novas = new Set(atuais);
            nomes.forEach((n) => (sim ? novas.add(n) : novas.delete(n)));

            return novas;
        });

    return (
        <Formulario
            {...rota}
            legenda={false}
            options={{ preserveScroll: true }}
            onSuccess={onFechar}
            className="flex min-h-0 flex-1 flex-col"
        >
            {({ processing, errors }) => (
                <>
                    <CorpoModal>
                        <Campo id="name" rotulo="Nome" erro={errors.name}>
                            <Input
                                id="name"
                                name="name"
                                defaultValue={papel?.name ?? ''}
                                required
                                maxLength={255}
                                autoFocus={!papel}
                                autoComplete="off"
                                placeholder="Ex.: Financeiro"
                            />
                        </Campo>

                        {[...marcadas].map((nome) => (
                            <input
                                key={nome}
                                type="hidden"
                                name="permissions[]"
                                value={nome}
                            />
                        ))}

                        <fieldset className="grid gap-3">
                            <div className="flex items-center justify-between gap-2">
                                <legend className="text-sm font-medium">
                                    Permissões{' '}
                                    <span className="font-normal text-muted-foreground">
                                        ({marcadas.size} de {todas.length})
                                    </span>
                                </legend>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    onClick={() =>
                                        marcar(
                                            todas,
                                            marcadas.size < todas.length,
                                        )
                                    }
                                >
                                    {marcadas.size < todas.length
                                        ? 'Marcar todas'
                                        : 'Desmarcar todas'}
                                </Button>
                            </div>

                            <div className="divide-y rounded-md border">
                                {grupos.map((grupo) => {
                                    const nomes = grupo.permissoes.map(
                                        (p) => p.name,
                                    );
                                    const quantas = nomes.filter((n) =>
                                        marcadas.has(n),
                                    ).length;
                                    const idGrupo = `grupo-${grupo.recurso || 'outras'}`;

                                    return (
                                        <div
                                            key={grupo.recurso || 'outras'}
                                            className="grid gap-2 px-3 py-3"
                                        >
                                            <div className="flex items-center gap-3">
                                                <Checkbox
                                                    id={idGrupo}
                                                    checked={
                                                        quantas === 0
                                                            ? false
                                                            : quantas ===
                                                                nomes.length
                                                              ? true
                                                              : 'indeterminate'
                                                    }
                                                    onCheckedChange={(v) =>
                                                        marcar(
                                                            nomes,
                                                            v === true,
                                                        )
                                                    }
                                                    className="size-5"
                                                />
                                                <Label
                                                    htmlFor={idGrupo}
                                                    className="font-semibold"
                                                >
                                                    {grupo.rotulo}
                                                </Label>
                                            </div>
                                            <div className="flex flex-wrap gap-x-5 gap-y-1 pl-8">
                                                {grupo.permissoes.map((p) => (
                                                    <div
                                                        key={p.name}
                                                        className="flex min-h-9 items-center gap-2"
                                                    >
                                                        <Checkbox
                                                            id={`perm-${p.name}`}
                                                            checked={marcadas.has(
                                                                p.name,
                                                            )}
                                                            onCheckedChange={(
                                                                v,
                                                            ) =>
                                                                marcar(
                                                                    [p.name],
                                                                    v === true,
                                                                )
                                                            }
                                                            className="size-5"
                                                        />
                                                        <Label
                                                            htmlFor={`perm-${p.name}`}
                                                            className="font-normal"
                                                            title={p.name}
                                                        >
                                                            {p.acao}
                                                        </Label>
                                                    </div>
                                                ))}
                                            </div>
                                        </div>
                                    );
                                })}
                            </div>
                            <InputError message={errors.permissions} />
                        </fieldset>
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
    );
}
