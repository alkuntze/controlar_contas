import type { InertiaLinkProps } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';

export type BreadcrumbItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
};

export type NavItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    icon?: LucideIcon | null;
    isActive?: boolean;
    /**
     * Tela ainda em Livewire (só durante a migração para o SPA): abre com recarga de página,
     * porque o Inertia não sabe exibir uma resposta que não é dele. Some na troca final.
     */
    livewire?: boolean;
};
