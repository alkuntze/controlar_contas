import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';

/**
 * Várias caixas de marcar que enviam `nome[]` com os valores marcados
 * (a caixa do Radix não envia nada sozinha). Controlado: quem usa guarda os marcados.
 */
export default function CaixasMarcacao({
    nome,
    opcoes,
    marcados,
    onMudar,
    className,
}: {
    nome: string;
    opcoes: { value: string; label: string }[];
    marcados: string[];
    onMudar: (marcados: string[]) => void;
    className?: string;
}) {
    const alternar = (valor: string, marcar: boolean) =>
        onMudar(
            marcar ? [...marcados, valor] : marcados.filter((m) => m !== valor),
        );

    return (
        <div className={cn('grid gap-1', className)}>
            {marcados.map((valor) => (
                <input
                    key={valor}
                    type="hidden"
                    name={`${nome}[]`}
                    value={valor}
                />
            ))}
            {opcoes.map((o) => {
                const id = `${nome}-${o.value}`;

                return (
                    <div
                        key={o.value}
                        className="flex min-h-9 items-center gap-3"
                    >
                        <Checkbox
                            id={id}
                            checked={marcados.includes(o.value)}
                            onCheckedChange={(v) =>
                                alternar(o.value, v === true)
                            }
                            className="size-5"
                        />
                        <Label htmlFor={id} className="font-normal">
                            {o.label}
                        </Label>
                    </div>
                );
            })}
        </div>
    );
}
