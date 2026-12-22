import { router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';

type Valores = Record<string, string>;

/**
 * Filtros, busca e ordenação de uma listagem, sem recarregar a página.
 * - A URL guarda os filtros (?busca=...&ativo=1): voltar e compartilhar o link funcionam.
 * - Texto digitado espera 300 ms antes de buscar; selects buscam na hora.
 * - Só recarrega as props indicadas em `apenas` (ex.: a lista), o resto da tela continua igual.
 * - Mudar um filtro volta para a página 1 (o `page` não é enviado).
 */
export function useFiltros<T extends Valores>(
    url: string,
    iniciais: T,
    { apenas, padrao }: { apenas: string[]; padrao: T },
) {
    const [filtros, setFiltros] = useState<T>(iniciais);
    const espera = useRef<ReturnType<typeof setTimeout>>(undefined);

    useEffect(() => () => clearTimeout(espera.current), []);

    const buscar = (valores: T) => {
        // Na URL só o que difere do padrão, para o link ficar limpo.
        const params = Object.fromEntries(
            Object.entries(valores).filter(
                ([campo, valor]) => valor !== '' && valor !== padrao[campo],
            ),
        );

        router.get(url, params, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            only: [...apenas, 'filtros'],
        });
    };

    const definir = (
        mudancas: Partial<T>,
        { esperar = false }: { esperar?: boolean } = {},
    ) => {
        const novos = { ...filtros, ...mudancas } as T;
        setFiltros(novos);
        clearTimeout(espera.current);

        if (esperar) {
            espera.current = setTimeout(() => buscar(novos), 300);
        } else {
            buscar(novos);
        }
    };

    const limpar = () => {
        clearTimeout(espera.current);
        setFiltros(padrao);
        buscar(padrao);
    };

    /** Quantos filtros estão em uso (para o selo do botão "Filtros" no celular). */
    const ativos = (campos: (keyof T)[]) =>
        campos.filter((c) => filtros[c] !== padrao[c]).length;

    return { filtros, definir, limpar, ativos };
}
