import type { LucideIcon } from 'lucide-react';
import { Card } from '@/components/ui/card';

/** Aviso de lista sem resultados. */
export default function ListaVazia({
    icone: Icone,
    texto,
}: {
    icone: LucideIcon;
    texto: string;
}) {
    return (
        <Card className="flex flex-col items-center gap-2 py-12 text-center text-muted-foreground">
            <Icone className="size-8 opacity-40" />
            <p>{texto}</p>
        </Card>
    );
}
