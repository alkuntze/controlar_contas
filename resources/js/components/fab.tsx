import type { LucideIcon } from 'lucide-react';
import { Button } from '@/components/ui/button';

/** Botão flutuante de "novo" no celular (no computador o botão fica no cabeçalho da tela). */
export default function Fab({
    rotulo,
    icone: Icone,
    onClick,
}: {
    rotulo: string;
    icone: LucideIcon;
    onClick: () => void;
}) {
    return (
        <Button
            onClick={onClick}
            aria-label={rotulo}
            className="fixed right-4 bottom-[calc(1rem+env(safe-area-inset-bottom))] z-40 size-14 rounded-full shadow-lg md:hidden [&_svg:not([class*='size-'])]:size-6"
        >
            <Icone />
        </Button>
    );
}
