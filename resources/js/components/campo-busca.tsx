import { Search } from 'lucide-react';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

/** Campo de busca das listagens (o rótulo some no celular, onde o espaço é curto). */
export default function CampoBusca({
    valor,
    onMudar,
    placeholder,
}: {
    valor: string;
    onMudar: (valor: string) => void;
    placeholder: string;
}) {
    return (
        <div className="grid gap-1.5">
            <Label htmlFor="busca" className="max-md:sr-only">
                Buscar
            </Label>
            <div className="relative">
                <Search className="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground" />
                <Input
                    id="busca"
                    type="search"
                    value={valor}
                    onChange={(e) => onMudar(e.target.value)}
                    placeholder={placeholder}
                    className="pl-8"
                />
            </div>
        </div>
    );
}
