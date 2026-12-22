import { EllipsisVertical, Pencil, Trash2 } from 'lucide-react';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';

type Props = {
    /** Nome do registro, para o leitor de tela. */
    nome: string;
    onEditar?: () => void;
    onExcluir?: () => void;
};

/** Ações de uma linha na tabela (computador): botões Editar e Excluir. */
export function AcoesTabela({ onEditar, onExcluir }: Props) {
    return (
        <div className="flex justify-end gap-1">
            {onEditar && (
                <Button variant="ghost" size="sm" onClick={onEditar}>
                    <Pencil />
                    Editar
                </Button>
            )}
            {onExcluir && (
                <Button
                    variant="ghost"
                    size="sm"
                    className="text-destructive hover:text-destructive"
                    onClick={onExcluir}
                >
                    <Trash2 />
                    Excluir
                </Button>
            )}
        </div>
    );
}

/** Ações de um cartão (celular): menu "⋯" com área de toque grande. */
export function AcoesCartao({ nome, onEditar, onExcluir }: Props) {
    if (!onEditar && !onExcluir) {
        return null;
    }

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button
                    variant="ghost"
                    size="icon"
                    className="size-11 shrink-0"
                    aria-label={`Ações de ${nome}`}
                >
                    <EllipsisVertical />
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end">
                {onEditar && (
                    <DropdownMenuItem onSelect={onEditar}>
                        <Pencil />
                        Editar
                    </DropdownMenuItem>
                )}
                {onExcluir && (
                    <DropdownMenuItem
                        variant="destructive"
                        onSelect={onExcluir}
                    >
                        <Trash2 />
                        Excluir
                    </DropdownMenuItem>
                )}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
