import { usePage } from '@inertiajs/react';

/**
 * Permissões do usuário (spatie/laravel-permission), para esconder/mostrar menus e ações.
 * Equivale ao @can das telas Blade. O backend sempre valida de novo.
 */
export function usePermissoes() {
    const { permissoes, papeis } = usePage().props.auth;

    const pode = (permissao: string) => permissoes.includes(permissao);

    return {
        pode,
        administrador: papeis.includes('Administrador'),
        veLancamentos: pode('view_any_transactions'),
        veContas: pode('view_any_accounts'),
        veCategorias: pode('view_any_categories'),
        veContasRecorrentes: pode('view_any_recurring_bills'),
        vePessoas: pode('view_any_people'),
        veUsuarios: pode('view_any_users'),
        vePapeis: pode('view_any_roles'),
        vePermissoes: pode('view_any_permissions'),
        veAuditoria: pode('view_any_audit_logs'),
    };
}
