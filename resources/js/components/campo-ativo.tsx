import { useState } from 'react';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';

/**
 * Caixa "Ativa" dos formulários. Envia sempre active=1 ou active=0
 * (a caixa do Radix não envia nada quando desmarcada).
 * Use com `key` no formulário para reiniciar o valor ao trocar de registro.
 */
export default function CampoAtivo({
    inicial,
    rotulo,
}: {
    inicial: boolean;
    rotulo: string;
}) {
    const [ativa, setAtiva] = useState(inicial);

    return (
        <div className="flex items-center gap-3">
            <input type="hidden" name="active" value={ativa ? '1' : '0'} />
            <Checkbox
                id="active"
                checked={ativa}
                onCheckedChange={(v) => setAtiva(v === true)}
                className="size-5"
            />
            <Label htmlFor="active">{rotulo}</Label>
        </div>
    );
}
