import Campo from '@/components/campo';
import Formulario from '@/components/formulario';
import type {
    Lancamento,
    OpcoesLancamento,
} from '@/components/lancamentos/tipos';
import ModalFormulario, {
    AcoesModal,
    CorpoModal,
} from '@/components/modal-formulario';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { NativeSelect } from '@/components/ui/native-select';
import { Spinner } from '@/components/ui/spinner';
import ValorInput from '@/components/valor-input';
import { hojeIso } from '@/lib/formatos';
import { pay } from '@/routes/transactions';

/** "Pagar": registra valor pago, conta e data de uma saída. */
export default function PagarLancamento({
    lancamento,
    opcoes,
    onFechar,
}: {
    lancamento: Lancamento | null;
    opcoes: OpcoesLancamento;
    onFechar: () => void;
}) {
    return (
        <ModalFormulario
            aberto={lancamento !== null}
            onFechar={onFechar}
            titulo="Registrar pagamento"
            descricao={lancamento?.description}
        >
            {lancamento && (
                <Formulario
                    key={lancamento.id}
                    {...pay.form(lancamento.id)}
                    legenda={false}
                    options={{ preserveScroll: true }}
                    onSuccess={onFechar}
                    className="flex min-h-0 flex-1 flex-col"
                >
                    {({ processing, errors }) => (
                        <>
                            <CorpoModal>
                                <Campo
                                    id="p-amount"
                                    rotulo="Valor pago"
                                    erro={errors.amount}
                                >
                                    <ValorInput
                                        id="p-amount"
                                        name="amount"
                                        inicial={lancamento.amount}
                                        required
                                    />
                                </Campo>
                                <Campo
                                    id="p-account_id"
                                    rotulo="Conta"
                                    erro={errors.account_id}
                                >
                                    <NativeSelect
                                        id="p-account_id"
                                        name="account_id"
                                        opcoes={opcoes.contas}
                                        defaultValue={lancamento.account_id}
                                        required
                                    />
                                </Campo>
                                <Campo
                                    id="p-paid_at"
                                    rotulo="Data de pagamento"
                                    erro={errors.paid_at}
                                >
                                    <Input
                                        id="p-paid_at"
                                        name="paid_at"
                                        type="date"
                                        defaultValue={hojeIso()}
                                        required
                                    />
                                </Campo>
                            </CorpoModal>
                            <AcoesModal>
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={onFechar}
                                >
                                    Cancelar
                                </Button>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    Confirmar pagamento
                                </Button>
                            </AcoesModal>
                        </>
                    )}
                </Formulario>
            )}
        </ModalFormulario>
    );
}
