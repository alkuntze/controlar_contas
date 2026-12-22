import { ArrowDownLeft, ArrowLeftRight, ArrowUpRight } from 'lucide-react';
import type {
    Lancamento,
    StatusLancamento,
} from '@/components/lancamentos/tipos';
import { Badge } from '@/components/ui/badge';
import { formatarValor } from '@/lib/formatos';
import { cn } from '@/lib/utils';

const CORES: Record<StatusLancamento, string> = {
    paid: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-300',
    received:
        'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-300',
    overdue: 'bg-red-100 text-red-800 dark:bg-red-900/50 dark:text-red-300',
    pending: 'bg-muted text-muted-foreground',
    transferred: 'bg-sky-100 text-sky-800 dark:bg-sky-900/50 dark:text-sky-300',
};

/** Pago / Recebido / Atrasado / Pendente / Concluída. */
export function SeloStatus({ lancamento }: { lancamento: Lancamento }) {
    return (
        <Badge className={cn('border-transparent', CORES[lancamento.status])}>
            {lancamento.status_label}
        </Badge>
    );
}

/** Cor do valor: entrada verde, saída vermelha, movimentação neutra. */
export function corValor(valor: number, tipo?: Lancamento['type']): string {
    if (tipo === 'transfer') {
        return 'text-foreground';
    }

    return (tipo ?? (valor < 0 ? 'expense' : 'income')) === 'expense'
        ? 'text-red-700 dark:text-red-400'
        : 'text-emerald-700 dark:text-emerald-400';
}

/** Valor com sinal: saída "-1.234,56", entrada "1.234,56". */
export function ValorLancamento({
    lancamento,
    className,
}: {
    lancamento: Lancamento;
    className?: string;
}) {
    return (
        <span
            className={cn(
                'font-medium whitespace-nowrap tabular-nums',
                corValor(lancamento.amount, lancamento.type),
                className,
            )}
        >
            {lancamento.type === 'expense' && '-'}
            {formatarValor(lancamento.amount)}
        </span>
    );
}

/** Ícone do tipo (entrada ↙, saída ↗, movimentação ⇄), com o nome para o leitor de tela. */
export function IconeTipo({ lancamento }: { lancamento: Lancamento }) {
    const Icone =
        lancamento.type === 'income'
            ? ArrowDownLeft
            : lancamento.type === 'expense'
              ? ArrowUpRight
              : ArrowLeftRight;

    return (
        <span
            title={lancamento.type_label}
            className={cn(
                'inline-flex size-7 shrink-0 items-center justify-center rounded-full',
                lancamento.type === 'income'
                    ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/50 dark:text-emerald-300'
                    : lancamento.type === 'expense'
                      ? 'bg-red-100 text-red-700 dark:bg-red-900/50 dark:text-red-300'
                      : 'bg-sky-100 text-sky-700 dark:bg-sky-900/50 dark:text-sky-300',
            )}
        >
            <Icone className="size-4" />
            <span className="sr-only">{lancamento.type_label}</span>
        </span>
    );
}
