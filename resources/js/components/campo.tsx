import type { ReactNode } from 'react';
import InputError from '@/components/input-error';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';

/**
 * Bloco de um campo de formulário: rótulo, o campo e a mensagem de erro.
 * O asterisco dos obrigatórios vem do CSS (campo com `required`).
 */
export default function Campo({
    id,
    rotulo,
    erro,
    className,
    children,
}: {
    id: string;
    rotulo: string;
    erro?: string;
    className?: string;
    children: ReactNode;
}) {
    return (
        <div className={cn('grid content-start gap-2', className)}>
            <Label htmlFor={id}>{rotulo}</Label>
            {children}
            <InputError message={erro} />
        </div>
    );
}
