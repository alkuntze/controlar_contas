import type { ReactNode } from 'react';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

/**
 * Modal de criar/editar. No celular ocupa a tela toda (com os botões presos no rodapé,
 * ver <AcoesModal>); no computador é uma janela centralizada.
 */
export default function ModalFormulario({
    aberto,
    onFechar,
    titulo,
    descricao,
    children,
}: {
    aberto: boolean;
    onFechar: () => void;
    titulo: string;
    descricao?: string;
    children: ReactNode;
}) {
    return (
        <Dialog open={aberto} onOpenChange={(aberto) => !aberto && onFechar()}>
            <DialogContent className="flex max-h-dvh flex-col gap-0 p-0 max-sm:inset-0 max-sm:h-dvh max-sm:max-w-none max-sm:translate-x-0 max-sm:translate-y-0 max-sm:rounded-none max-sm:border-0 sm:max-h-[90dvh]">
                <DialogHeader className="border-b px-6 py-4 text-left">
                    <DialogTitle>{titulo}</DialogTitle>
                    {descricao && (
                        <DialogDescription>{descricao}</DialogDescription>
                    )}
                </DialogHeader>
                <div className="flex min-h-0 flex-1 flex-col">{children}</div>
            </DialogContent>
        </Dialog>
    );
}

/** Corpo rolável do formulário dentro do modal. */
export function CorpoModal({ children }: { children: ReactNode }) {
    return (
        <div className="grid flex-1 content-start gap-5 overflow-y-auto px-6 py-5">
            {children}
        </div>
    );
}

/** Botões do modal: presos no rodapé (no celular, acima da barra do sistema). */
export function AcoesModal({ children }: { children: ReactNode }) {
    return (
        <div className="flex gap-2 border-t bg-background px-6 py-4 pb-[calc(1rem+env(safe-area-inset-bottom))] sm:justify-end max-sm:[&>*]:h-11 max-sm:[&>*]:flex-1">
            {children}
        </div>
    );
}
