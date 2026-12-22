import { formatarValor } from '@/lib/formatos';
import { cn } from '@/lib/utils';

export type Item = { nome: string; valor: number };

/**
 * Lista de barras horizontais, do maior para o menor valor (em vez de rosca/pizza,
 * que não deixa comparar valores próximos). Nome, barra e valor por linha; o valor
 * fica escrito, então a cor nunca é a única pista.
 * - `saida`: todas as barras na cor de saída.
 * - `saldo`: barra a partir do zero, verde se positivo e vermelha se negativo.
 */
export default function Barras({
    itens,
    tipo,
    vazio,
}: {
    itens: Item[];
    tipo: 'saida' | 'saldo';
    vazio: string;
}) {
    if (itens.length === 0) {
        return (
            <p className="py-6 text-center text-sm text-muted-foreground">
                {vazio}
            </p>
        );
    }

    const ordenados = [...itens].sort((a, b) => b.valor - a.valor);
    const maior = Math.max(...ordenados.map((i) => Math.abs(i.valor)), 0.01);
    const temNegativo = tipo === 'saldo' && ordenados.some((i) => i.valor < 0);

    return (
        <ul className="grid gap-2.5">
            {ordenados.map((item) => {
                const largura = `${Math.max((Math.abs(item.valor) / maior) * 100, item.valor === 0 ? 0 : 1)}%`;
                const negativo = item.valor < 0;
                const cor =
                    tipo === 'saida' || negativo
                        ? 'bg-[#dc2626] dark:bg-[#ef4444]'
                        : 'bg-[#059669] dark:bg-[#10b981]';

                return (
                    <li
                        key={item.nome}
                        className="grid grid-cols-[minmax(0,9rem)_1fr_auto] items-center gap-3 text-sm max-sm:grid-cols-[1fr_auto]"
                        title={`${item.nome}: R$ ${formatarValor(item.valor)}`}
                    >
                        <span className="truncate">{item.nome}</span>
                        <span
                            className={cn(
                                'relative h-2.5 max-sm:col-span-2 max-sm:row-start-2',
                                temNegativo && 'grid grid-cols-2',
                            )}
                        >
                            {temNegativo ? (
                                <>
                                    <span className="relative border-r border-border">
                                        {negativo && (
                                            <span
                                                className={cn(
                                                    'absolute inset-y-0 right-0 rounded-l-sm',
                                                    cor,
                                                )}
                                                style={{ width: largura }}
                                            />
                                        )}
                                    </span>
                                    <span className="relative">
                                        {!negativo && (
                                            <span
                                                className={cn(
                                                    'absolute inset-y-0 left-0 rounded-r-sm',
                                                    cor,
                                                )}
                                                style={{ width: largura }}
                                            />
                                        )}
                                    </span>
                                </>
                            ) : (
                                <span
                                    className={cn(
                                        'absolute inset-y-0 left-0 rounded-r-sm',
                                        cor,
                                    )}
                                    style={{ width: largura }}
                                />
                            )}
                        </span>
                        <span className="text-right font-medium tabular-nums max-sm:col-start-2 max-sm:row-start-1">
                            {tipo === 'saida' && item.valor > 0 && '-'}
                            {formatarValor(item.valor)}
                        </span>
                    </li>
                );
            })}
        </ul>
    );
}
