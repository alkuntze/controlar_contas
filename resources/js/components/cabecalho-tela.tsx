import { Plus } from 'lucide-react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';

/** Título da tela com o botão "Novo" (só no computador; no celular o botão é flutuante, ver <Fab>). */
export default function CabecalhoTela({
    titulo,
    descricao,
    rotuloNovo,
    onNovo,
}: {
    titulo: string;
    descricao?: string;
    rotuloNovo?: string;
    onNovo?: () => void;
}) {
    return (
        <div className="flex items-start justify-between gap-4">
            <Heading title={titulo} description={descricao} />
            {onNovo && rotuloNovo && (
                <Button className="hidden md:inline-flex" onClick={onNovo}>
                    <Plus />
                    {rotuloNovo}
                </Button>
            )}
        </div>
    );
}
