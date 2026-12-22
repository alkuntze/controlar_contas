import { ArrowDown, ArrowUp, ArrowUpDown } from 'lucide-react';

export type Direcao = 'asc' | 'desc';

/** Cabeçalho de coluna que ordena a lista (clicar de novo inverte a ordem). */
export default function Ordenavel({
    coluna,
    rotulo,
    ordem,
    direcao,
    onOrdenar,
}: {
    coluna: string;
    rotulo: string;
    ordem: string;
    direcao: Direcao;
    onOrdenar: (coluna: string, direcao: Direcao) => void;
}) {
    const ativa = ordem === coluna;
    const Icone = !ativa
        ? ArrowUpDown
        : direcao === 'asc'
          ? ArrowUp
          : ArrowDown;

    return (
        <button
            type="button"
            onClick={() =>
                onOrdenar(coluna, ativa && direcao === 'asc' ? 'desc' : 'asc')
            }
            className="-ml-2 inline-flex cursor-pointer items-center gap-1.5 rounded-md px-2 py-1 hover:bg-muted hover:text-foreground"
            aria-sort={
                ativa
                    ? direcao === 'asc'
                        ? 'ascending'
                        : 'descending'
                    : 'none'
            }
        >
            {rotulo}
            <Icone
                className={ativa ? 'size-3.5' : 'size-3.5 opacity-40'}
                aria-hidden
            />
        </button>
    );
}
