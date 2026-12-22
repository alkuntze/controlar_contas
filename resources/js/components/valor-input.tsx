import { useState } from 'react';
import { Input } from '@/components/ui/input';
import { formatarValor, mascararValor } from '@/lib/formatos';

/**
 * Campo de valor em reais com máscara (1.234,56). No celular abre o teclado numérico.
 * Envia o texto mascarado no `name`, que o backend converte (App\Support\Money::parse).
 */
export default function ValorInput({
    id,
    name,
    inicial,
    required,
}: {
    id: string;
    name: string;
    /** Valor inicial em número (ex.: 47.57). */
    inicial?: number | null;
    required?: boolean;
}) {
    const [valor, setValor] = useState(formatarValor(inicial));

    return (
        <div className="relative">
            <span className="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-sm text-muted-foreground">
                R$
            </span>
            <Input
                id={id}
                name={name}
                value={valor}
                onChange={(e) => setValor(mascararValor(e.target.value))}
                inputMode="numeric"
                autoComplete="off"
                placeholder="0,00"
                required={required}
                className="pl-9 tabular-nums"
            />
        </div>
    );
}
