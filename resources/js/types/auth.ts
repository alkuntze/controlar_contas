export type User = {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    [key: string]: unknown;
};

export type Auth = {
    user: User;
    /** Nomes das permissões do usuário (ex.: "view_any_transactions"). O backend sempre confere de novo. */
    permissoes: string[];
    /** Papéis do usuário (ex.: "Administrador", "Usuário"). */
    papeis: string[];
};
