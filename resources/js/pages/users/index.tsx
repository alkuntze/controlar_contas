import { Head, router } from '@inertiajs/react';
import { Plus, UserCog } from 'lucide-react';
import { useState } from 'react';
import { AcoesCartao, AcoesTabela } from '@/components/acoes-linha';
import CabecalhoTela from '@/components/cabecalho-tela';
import CaixasMarcacao from '@/components/caixas-marcacao';
import Campo from '@/components/campo';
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
import PasswordInput from '@/components/password-input';
import { Badge } from '@/components/ui/badge';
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
import { destroy, index, store, update } from '@/routes/users';
import type { BreadcrumbItem } from '@/types';

type Usuario = {
    id: number;
    name: string;
    email: string;
    person_id: number | null;
    person_name: string | null;
    roles: string[];
    /** É o usuário logado (não pode se excluir). */
    eu: boolean;
};

type FiltrosUsuarios = {
    busca: string;
    papel: string;
    ordem: string;
    direcao: Direcao;
};

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Usuários', href: index() }];

const padrao: FiltrosUsuarios = {
    busca: '',
    papel: '',
    ordem: 'name',
    direcao: 'asc',
};

/** Modal aberto: novo usuário (null) ou o usuário sendo editado. */
type Modal = { usuario: Usuario | null } | null;

function Papeis({ papeis }: { papeis: string[] }) {
    if (papeis.length === 0) {
        return <span className="text-muted-foreground">Sem papel</span>;
    }

    return (
        <span className="flex flex-wrap gap-1">
            {papeis.map((p) => (
                <Badge key={p} variant="secondary">
                    {p}
                </Badge>
            ))}
        </span>
    );
}

export default function Usuarios({
    usuarios,
    filtros: iniciais,
    papeis,
    pessoas,
}: {
    usuarios: Paginado<Usuario>;
    filtros: FiltrosUsuarios;
    papeis: string[];
    pessoas: Opcao[];
}) {
    const { pode } = usePermissoes();
    const [modal, setModal] = useState<Modal>(null);
    const { filtros, definir, limpar, ativos } = useFiltros(
        index().url,
        iniciais,
        { apenas: ['usuarios'], padrao },
    );

    const ordenar = (ordem: string, direcao: Direcao) =>
        definir({ ordem, direcao });

    const novo = pode('create_users')
        ? () => setModal({ usuario: null })
        : undefined;
    const editar = (usuario: Usuario) =>
        pode('update_users') ? () => setModal({ usuario }) : undefined;
    const excluir = (usuario: Usuario) =>
        pode('delete_users') && !usuario.eu
            ? async () => {
                  const ok = await confirmar({
                      titulo: `Excluir o usuário ${usuario.name}?`,
                      texto: 'Ele perde o acesso ao sistema. Os registros de auditoria dele continuam guardados.',
                      botao: 'Excluir',
                      perigo: true,
                  });

                  if (ok) {
                      router.delete(destroy(usuario.id).url, {
                          preserveScroll: true,
                      });
                  }
              }
            : undefined;

    const opcoesPapeis = papeis.map((p) => ({ value: p, label: p }));

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Usuários" />

            <div className="mx-auto w-full max-w-6xl space-y-4 p-4 pb-24 md:p-6">
                <CabecalhoTela
                    titulo="Usuários"
                    descricao="Quem acessa o sistema e com quais papéis"
                    rotuloNovo="Novo usuário"
                    onNovo={novo}
                />

                <Filtros
                    ativos={ativos(['papel'])}
                    onLimpar={limpar}
                    busca={
                        <CampoBusca
                            valor={filtros.busca}
                            onMudar={(busca) =>
                                definir({ busca }, { esperar: true })
                            }
                            placeholder="Nome ou e-mail..."
                        />
                    }
                >
                    <div className="grid gap-1.5 md:w-48">
                        <Label htmlFor="filtro-papel">Papel</Label>
                        <NativeSelect
                            id="filtro-papel"
                            vazio="Todos"
                            opcoes={opcoesPapeis}
                            value={filtros.papel}
                            onChange={(e) => definir({ papel: e.target.value })}
                        />
                    </div>
                    <div className="grid gap-1.5 md:hidden">
                        <Label htmlFor="filtro-ordem">Ordenar por</Label>
                        <NativeSelect
                            id="filtro-ordem"
                            opcoes={[
                                { value: 'name-asc', label: 'Nome (A a Z)' },
                                { value: 'name-desc', label: 'Nome (Z a A)' },
                                { value: 'email-asc', label: 'E-mail' },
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

                {usuarios.data.length === 0 ? (
                    <ListaVazia
                        icone={UserCog}
                        texto="Nenhum usuário encontrado."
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
                                        <TableHead>
                                            <Ordenavel
                                                coluna="email"
                                                rotulo="E-mail"
                                                ordem={filtros.ordem}
                                                direcao={filtros.direcao}
                                                onOrdenar={ordenar}
                                            />
                                        </TableHead>
                                        <TableHead className="w-40">
                                            Pessoa
                                        </TableHead>
                                        <TableHead className="w-48">
                                            Papéis
                                        </TableHead>
                                        <TableHead className="w-48 pr-4 text-right">
                                            Ações
                                        </TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {usuarios.data.map((usuario) => (
                                        <TableRow key={usuario.id}>
                                            <TableCell className="pl-4 font-medium">
                                                {usuario.name}
                                                {usuario.eu && (
                                                    <span className="ml-2 text-xs font-normal text-muted-foreground">
                                                        (você)
                                                    </span>
                                                )}
                                            </TableCell>
                                            <TableCell className="text-muted-foreground">
                                                {usuario.email}
                                            </TableCell>
                                            <TableCell className="text-muted-foreground">
                                                {usuario.person_name ?? '—'}
                                            </TableCell>
                                            <TableCell>
                                                <Papeis
                                                    papeis={usuario.roles}
                                                />
                                            </TableCell>
                                            <TableCell className="pr-4">
                                                <AcoesTabela
                                                    nome={usuario.name}
                                                    onEditar={editar(usuario)}
                                                    onExcluir={excluir(usuario)}
                                                />
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </Card>

                        {/* Celular: cartões */}
                        <ul className="grid gap-2 md:hidden">
                            {usuarios.data.map((usuario) => (
                                <li key={usuario.id}>
                                    <Card className="flex-row items-center gap-3 px-4 py-3">
                                        <button
                                            type="button"
                                            disabled={!editar(usuario)}
                                            onClick={editar(usuario)}
                                            className="flex min-h-11 min-w-0 flex-1 flex-col items-start justify-center gap-1 text-left"
                                        >
                                            <span className="font-medium">
                                                {usuario.name}
                                                {usuario.eu && (
                                                    <span className="ml-2 text-xs font-normal text-muted-foreground">
                                                        (você)
                                                    </span>
                                                )}
                                            </span>
                                            <span className="w-full truncate text-sm text-muted-foreground">
                                                {usuario.email}
                                            </span>
                                            <Papeis papeis={usuario.roles} />
                                        </button>
                                        <AcoesCartao
                                            nome={usuario.name}
                                            onEditar={editar(usuario)}
                                            onExcluir={excluir(usuario)}
                                        />
                                    </Card>
                                </li>
                            ))}
                        </ul>
                    </>
                )}

                <Paginacao pagina={usuarios} apenas={['usuarios']} />
            </div>

            {novo && <Fab rotulo="Novo usuário" icone={Plus} onClick={novo} />}

            <FormUsuario
                modal={modal}
                papeis={opcoesPapeis}
                pessoas={pessoas}
                onFechar={() => setModal(null)}
            />
        </AppLayout>
    );
}

function FormUsuario({
    modal,
    papeis,
    pessoas,
    onFechar,
}: {
    modal: Modal;
    papeis: { value: string; label: string }[];
    pessoas: Opcao[];
    onFechar: () => void;
}) {
    const usuario = modal?.usuario ?? null;

    return (
        <ModalFormulario
            aberto={modal !== null}
            onFechar={onFechar}
            titulo={usuario ? 'Editar usuário' : 'Novo usuário'}
        >
            {modal && (
                <CamposUsuario
                    key={usuario?.id ?? 'novo'}
                    usuario={usuario}
                    papeis={papeis}
                    pessoas={pessoas}
                    onFechar={onFechar}
                />
            )}
        </ModalFormulario>
    );
}

function CamposUsuario({
    usuario,
    papeis,
    pessoas,
    onFechar,
}: {
    usuario: Usuario | null;
    papeis: { value: string; label: string }[];
    pessoas: Opcao[];
    onFechar: () => void;
}) {
    const [marcados, setMarcados] = useState<string[]>(usuario?.roles ?? []);
    const rota = usuario ? update.form(usuario.id) : store.form();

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
                                defaultValue={usuario?.name ?? ''}
                                required
                                maxLength={255}
                                autoFocus
                                autoComplete="off"
                            />
                        </Campo>

                        <Campo id="email" rotulo="E-mail" erro={errors.email}>
                            <Input
                                id="email"
                                name="email"
                                type="email"
                                inputMode="email"
                                defaultValue={usuario?.email ?? ''}
                                required
                                maxLength={255}
                                autoComplete="off"
                                placeholder="nome@exemplo.com"
                            />
                        </Campo>

                        <div className="grid gap-2">
                            <Label htmlFor="password">Senha</Label>
                            <PasswordInput
                                id="password"
                                name="password"
                                required={!usuario}
                                minLength={8}
                                autoComplete="new-password"
                                placeholder={
                                    usuario
                                        ? 'Deixe em branco para manter a atual'
                                        : 'Pelo menos 8 caracteres'
                                }
                            />
                            <InputError message={errors.password} />
                        </div>

                        <Campo
                            id="person_id"
                            rotulo="Pessoa"
                            erro={errors.person_id}
                        >
                            <NativeSelect
                                id="person_id"
                                name="person_id"
                                vazio="Nenhuma"
                                opcoes={pessoas}
                                defaultValue={usuario?.person_id ?? ''}
                            />
                        </Campo>

                        <fieldset className="grid gap-2">
                            <legend className="mb-1 text-sm font-medium">
                                Papéis
                            </legend>
                            <CaixasMarcacao
                                nome="roles"
                                opcoes={papeis}
                                marcados={marcados}
                                onMudar={setMarcados}
                            />
                            <InputError message={errors.roles} />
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
