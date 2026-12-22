import {
    ArrowLeftRight,
    FolderTree,
    KeyRound,
    LayoutGrid,
    Repeat,
    ScrollText,
    ShieldCheck,
    UserCog,
    Users,
    Wallet,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { usePermissoes } from '@/hooks/use-permissoes';
import { dashboard } from '@/routes';
import { index as accountsIndex } from '@/routes/accounts';
import { index as auditLogsIndex } from '@/routes/audit-logs';
import { index as categoriesIndex } from '@/routes/categories';
import { index as peopleIndex } from '@/routes/people';
import { index as permissionsIndex } from '@/routes/permissions';
import { index as recurringBillsIndex } from '@/routes/recurring-bills';
import { index as rolesIndex } from '@/routes/roles';
import { index as transactionsIndex } from '@/routes/transactions';
import { index as usersIndex } from '@/routes/users';
import type { NavItem } from '@/types';

/**
 * Menu lateral: no celular vira gaveta, no computador pode ser recolhido para só os ícones.
 * `livewire: true` marca as telas que ainda não foram migradas para o SPA.
 */
export function AppSidebar() {
    const p = usePermissoes();
    const item = (mostrar: boolean, ...itens: NavItem[]) =>
        mostrar ? itens : [];

    const principal: NavItem[] = [
        {
            title: 'Painel',
            href: dashboard(),
            icon: LayoutGrid,
            livewire: true,
        },
        ...item(p.veLancamentos, {
            title: 'Lançamentos',
            href: transactionsIndex(),
            icon: ArrowLeftRight,
            livewire: true,
        }),
        ...item(p.veContasRecorrentes, {
            title: 'Contas recorrentes',
            href: recurringBillsIndex(),
            icon: Repeat,
            livewire: true,
        }),
        ...item(p.veContas, {
            title: 'Contas',
            href: accountsIndex(),
            icon: Wallet,
            livewire: true,
        }),
        ...item(p.veCategorias, {
            title: 'Categorias',
            href: categoriesIndex(),
            icon: FolderTree,
            livewire: true,
        }),
        ...item(p.vePessoas, {
            title: 'Pessoas',
            href: peopleIndex(),
            icon: Users,
            livewire: true,
        }),
    ];

    const administracao: NavItem[] = [
        ...item(p.veUsuarios, {
            title: 'Usuários',
            href: usersIndex(),
            icon: UserCog,
            livewire: true,
        }),
        ...item(p.vePapeis, {
            title: 'Papéis',
            href: rolesIndex(),
            icon: ShieldCheck,
            livewire: true,
        }),
        ...item(p.vePermissoes, {
            title: 'Permissões',
            href: permissionsIndex(),
            icon: KeyRound,
            livewire: true,
        }),
        ...item(p.veAuditoria, {
            title: 'Auditoria',
            href: auditLogsIndex(),
            icon: ScrollText,
            livewire: true,
        }),
    ];

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <a href={dashboard().url}>
                                <AppLogo />
                            </a>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain titulo="Financeiro" items={principal} />
                {administracao.length > 0 && (
                    <NavMain titulo="Administração" items={administracao} />
                )}
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
