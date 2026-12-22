import { CalendarRange, ChevronLeft, ChevronRight } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { formatarMes, somarMes } from '@/lib/formatos';

/**
 * Mês de competência com setas para o anterior/próximo e a opção "Todos os meses".
 * `valor` é "2026-12" ou `todas`.
 */
export default function SeletorMes({
    valor,
    todas,
    mesAtual,
    onMudar,
}: {
    valor: string;
    /** Valor de "Todos os meses"; sem ele, a opção não aparece. */
    todas?: string;
    mesAtual: string;
    onMudar: (valor: string) => void;
}) {
    const todosOsMeses = valor === todas;
    const mes = todosOsMeses ? mesAtual : valor;

    return (
        <div className="flex flex-wrap items-center gap-2">
            <div className="flex items-center rounded-md border bg-card shadow-xs">
                <Button
                    variant="ghost"
                    size="icon"
                    className="size-10 rounded-r-none"
                    aria-label="Mês anterior"
                    onClick={() => onMudar(somarMes(mes, -1))}
                >
                    <ChevronLeft />
                </Button>
                <label className="relative flex h-10 min-w-44 cursor-pointer items-center justify-center px-2 text-sm font-medium">
                    {todosOsMeses ? 'Todos os meses' : formatarMes(mes)}
                    <input
                        type="month"
                        value={mes}
                        onChange={(e) =>
                            e.target.value && onMudar(e.target.value)
                        }
                        aria-label="Escolher mês de competência"
                        className="absolute inset-0 cursor-pointer opacity-0"
                    />
                </label>
                <Button
                    variant="ghost"
                    size="icon"
                    className="size-10 rounded-l-none"
                    aria-label="Próximo mês"
                    onClick={() => onMudar(somarMes(mes, 1))}
                >
                    <ChevronRight />
                </Button>
            </div>
            {todosOsMeses || valor !== mesAtual ? (
                <Button
                    variant="ghost"
                    size="sm"
                    onClick={() => onMudar(mesAtual)}
                >
                    Mês atual
                </Button>
            ) : null}
            {todas && !todosOsMeses && (
                <Button
                    variant="ghost"
                    size="sm"
                    onClick={() => onMudar(todas)}
                    className="text-muted-foreground"
                >
                    <CalendarRange />
                    Todos os meses
                </Button>
            )}
        </div>
    );
}
