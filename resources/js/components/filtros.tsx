import { SlidersHorizontal, X } from 'lucide-react';
import type { ReactNode } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import {
    Sheet,
    SheetClose,
    SheetContent,
    SheetDescription,
    SheetFooter,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import { useIsMobile } from '@/hooks/use-mobile';

/**
 * Área de filtros de uma listagem.
 * - Computador: cartão com os campos lado a lado.
 * - Celular: botão "Filtros (n)" que abre um painel de baixo para cima.
 * A busca por texto (`busca`) fica sempre visível, fora do painel.
 */
export default function Filtros({
    busca,
    ativos,
    onLimpar,
    children,
}: {
    busca?: ReactNode;
    /** Quantos filtros (fora a busca) estão em uso. */
    ativos: number;
    onLimpar: () => void;
    children: ReactNode;
}) {
    const celular = useIsMobile();

    if (!celular) {
        return (
            <Card className="py-4">
                <CardContent className="flex flex-wrap items-end gap-4 px-4">
                    {busca && <div className="w-full max-w-xs">{busca}</div>}
                    {children}
                    <Button
                        variant="ghost"
                        size="sm"
                        onClick={onLimpar}
                        className="ml-auto text-muted-foreground"
                    >
                        <X />
                        Limpar filtros
                    </Button>
                </CardContent>
            </Card>
        );
    }

    return (
        <div className="flex items-end gap-2">
            {busca && <div className="flex-1">{busca}</div>}
            <Sheet>
                <SheetTrigger asChild>
                    <Button variant="outline" className="h-9 shrink-0">
                        <SlidersHorizontal />
                        Filtros
                        {ativos > 0 && (
                            <Badge className="ml-0.5 size-5 rounded-full p-0">
                                {ativos}
                            </Badge>
                        )}
                    </Button>
                </SheetTrigger>
                <SheetContent
                    side="bottom"
                    className="max-h-[85dvh] rounded-t-xl"
                >
                    <SheetHeader>
                        <SheetTitle>Filtros</SheetTitle>
                        <SheetDescription>
                            A lista atualiza assim que você muda um filtro.
                        </SheetDescription>
                    </SheetHeader>
                    <div className="grid gap-4 overflow-y-auto px-4">
                        {children}
                    </div>
                    <SheetFooter className="flex-row gap-2">
                        <Button
                            variant="outline"
                            className="h-11 flex-1"
                            onClick={onLimpar}
                        >
                            Limpar
                        </Button>
                        <SheetClose asChild>
                            <Button className="h-11 flex-1">
                                Ver resultados
                            </Button>
                        </SheetClose>
                    </SheetFooter>
                </SheetContent>
            </Sheet>
        </div>
    );
}
