import type { Opcao } from '@/components/ui/native-select';

export type TipoLancamento = 'income' | 'expense' | 'transfer';

export type StatusLancamento =
    'paid' | 'received' | 'overdue' | 'pending' | 'transferred';

export type Lancamento = {
    id: number;
    type: TipoLancamento;
    type_label: string;
    description: string;
    competency_date: string;
    due_date: string | null;
    paid_at: string | null;
    person_id: number | null;
    person_name: string | null;
    account_id: number;
    account_name: string;
    destination_account_id: number | null;
    destination_account_name: string | null;
    category_id: number | null;
    category_name: string | null;
    installment_number: number | null;
    installment_total: number | null;
    amount: number;
    notes: string | null;
    status: StatusLancamento;
    status_label: string;
};

export type OpcoesLancamento = {
    pessoas: Opcao[];
    contas: Opcao[];
    categorias: Opcao[];
};

/** Porcentagens de dízimo/oferta por pessoa ("geral" para quem não tem configuração própria). */
export type TabelaDizimo = Record<string, { dizimo: number; oferta: number }>;

/** Valores iniciais do "Novo lançamento" vindos de uma conta recorrente (?recorrente=ID). */
export type Recorrente = {
    recurring_bill_id: number;
    description: string;
    person_id: number | null;
    account_id: number | null;
    category_id: number | null;
    competency_date: string;
    due_date: string;
    amount: number | null;
};

export const TIPOS: { value: TipoLancamento; label: string }[] = [
    { value: 'expense', label: 'Saída' },
    { value: 'income', label: 'Entrada' },
    { value: 'transfer', label: 'Movimentação' },
];

export const STATUS: { value: StatusLancamento; label: string }[] = [
    { value: 'overdue', label: 'Atrasado' },
    { value: 'pending', label: 'Pendente' },
    { value: 'paid', label: 'Pago' },
    { value: 'received', label: 'Recebido' },
    { value: 'transferred', label: 'Concluída' },
];

export function parcela(l: Lancamento): string | null {
    return l.installment_number && l.installment_total
        ? `${l.installment_number}/${l.installment_total}`
        : null;
}
