import { Info } from 'lucide-react';
import { useState } from 'react';
import Campo from '@/components/campo';
import Formulario from '@/components/formulario';
import { IconeTipo } from '@/components/lancamentos/selos';
import { TIPOS } from '@/components/lancamentos/tipos';
import type {
    Lancamento,
    OpcoesLancamento,
    Recorrente,
    TabelaDizimo,
    TipoLancamento,
} from '@/components/lancamentos/tipos';
import { AcoesModal, CorpoModal } from '@/components/modal-formulario';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import ValorInput from '@/components/valor-input';
import { formatarValor, lerValor } from '@/lib/formatos';
import { store, update } from '@/routes/transactions';

const porcentagem = (n: number) =>
    `${n.toLocaleString('pt-BR', { maximumFractionDigits: 2 })}%`;

/**
 * Formulário de Novo/Editar lançamento (vai dentro do <ModalFormulario>).
 * Na Entrada nova, oferece dízimo e oferta automáticos com prévia do valor; o valor
 * gravado é sempre recalculado no servidor.
 */
export default function FormLancamento({
    lancamento,
    recorrente,
    opcoes,
    dizimo,
    onFechar,
}: {
    lancamento: Lancamento | null;
    recorrente: Recorrente | null;
    opcoes: OpcoesLancamento;
    dizimo: TabelaDizimo;
    onFechar: () => void;
}) {
    const inicial = lancamento ?? recorrente;
    const [tipo, setTipo] = useState<TipoLancamento>(
        lancamento?.type ?? 'expense',
    );
    const [pessoa, setPessoa] = useState(String(inicial?.person_id ?? ''));
    const [valor, setValor] = useState(formatarValor(inicial?.amount));
    const [dizimar, setDizimar] = useState(false);
    const [ofertar, setOfertar] = useState(false);
    const [modoOferta, setModoOferta] = useState<'percent' | 'value'>(
        'percent',
    );
    const [percentualOferta, setPercentualOferta] = useState('');
    const [valorOferta, setValorOferta] = useState('');

    const transferencia = tipo === 'transfer';
    const comDizimo = !lancamento && tipo === 'income';
    const percentuais = dizimo[pessoa] ?? dizimo.geral;
    const entrada = lerValor(valor);
    const valorDizimo = Math.round(entrada * percentuais.dizimo) / 100;
    const percentualUsado =
        percentualOferta !== '' ? Number(percentualOferta) : percentuais.oferta;
    const valorDaOferta =
        modoOferta === 'value'
            ? lerValor(valorOferta)
            : Math.round(entrada * percentualUsado) / 100;

    return (
        <Formulario
            {...(lancamento ? update.form(lancamento.id) : store.form())}
            legenda={false}
            // preserveState: a lista recarrega sem remontar a tela (senão o
            // ?recorrente=ID da URL reabriria este modal depois de salvar).
            options={{ preserveScroll: true, preserveState: true }}
            onSuccess={onFechar}
            className="flex min-h-0 flex-1 flex-col"
        >
            {({ processing, errors }) => (
                <>
                    <CorpoModal>
                        {recorrente && !lancamento && (
                            <p className="flex gap-2 rounded-md border border-sky-200 bg-sky-50 px-3 py-2 text-sm text-sky-900 dark:border-sky-900 dark:bg-sky-950 dark:text-sky-200">
                                <Info className="mt-0.5 size-4 shrink-0" />
                                <span>
                                    Gerado a partir da conta recorrente{' '}
                                    <strong>{recorrente.description}</strong>.
                                    Confira o valor e as datas antes de salvar.
                                </span>
                            </p>
                        )}
                        {recorrente && !lancamento && (
                            <input
                                type="hidden"
                                name="recurring_bill_id"
                                value={recorrente.recurring_bill_id}
                            />
                        )}

                        <div className="grid gap-2">
                            <Label>Tipo</Label>
                            <input type="hidden" name="type" value={tipo} />
                            <ToggleGroup
                                type="single"
                                variant="outline"
                                value={tipo}
                                onValueChange={(v) =>
                                    v && setTipo(v as TipoLancamento)
                                }
                                className="w-full"
                            >
                                {TIPOS.map((t) => (
                                    <ToggleGroupItem
                                        key={t.value}
                                        value={t.value}
                                        className="h-10 flex-1 gap-2 data-[state=on]:bg-primary/10 data-[state=on]:text-foreground"
                                    >
                                        <IconeTipo
                                            lancamento={
                                                {
                                                    type: t.value,
                                                    type_label: t.label,
                                                } as Lancamento
                                            }
                                        />
                                        {t.label}
                                    </ToggleGroupItem>
                                ))}
                            </ToggleGroup>
                            {transferencia && (
                                <p className="text-xs text-muted-foreground">
                                    Transferência entre contas: tira o valor de
                                    uma conta e coloca em outra. Não entra nos
                                    totais de Entradas e Saídas, só no saldo de
                                    cada conta.
                                </p>
                            )}
                        </div>

                        <Campo
                            id="description"
                            rotulo="Descrição"
                            erro={errors.description}
                        >
                            <Input
                                id="description"
                                name="description"
                                defaultValue={inicial?.description ?? ''}
                                required
                                maxLength={255}
                                autoComplete="off"
                                placeholder={
                                    transferencia
                                        ? 'Ex.: Reserva para o IPVA'
                                        : 'Ex.: Conta de luz'
                                }
                            />
                        </Campo>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <Campo
                                id="amount"
                                rotulo="Valor"
                                erro={errors.amount}
                            >
                                <ValorInput
                                    id="amount"
                                    name="amount"
                                    inicial={inicial?.amount}
                                    required
                                    onMudar={setValor}
                                />
                            </Campo>
                            {!transferencia && (
                                <Campo
                                    id="person_id"
                                    rotulo="Pessoa"
                                    erro={errors.person_id}
                                >
                                    <NativeSelect
                                        id="person_id"
                                        name="person_id"
                                        vazio="Nenhuma"
                                        opcoes={opcoes.pessoas}
                                        value={pessoa}
                                        onChange={(e) =>
                                            setPessoa(e.target.value)
                                        }
                                    />
                                </Campo>
                            )}
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <Campo
                                id="account_id"
                                rotulo={
                                    transferencia ? 'Conta de origem' : 'Conta'
                                }
                                erro={errors.account_id}
                            >
                                <NativeSelect
                                    id="account_id"
                                    name="account_id"
                                    vazio="Selecione..."
                                    opcoes={opcoes.contas}
                                    defaultValue={inicial?.account_id ?? ''}
                                    required
                                />
                            </Campo>
                            {transferencia ? (
                                <Campo
                                    id="destination_account_id"
                                    rotulo="Conta de destino"
                                    erro={errors.destination_account_id}
                                >
                                    <NativeSelect
                                        id="destination_account_id"
                                        name="destination_account_id"
                                        vazio="Selecione..."
                                        opcoes={opcoes.contas}
                                        defaultValue={
                                            lancamento?.destination_account_id ??
                                            ''
                                        }
                                        required
                                    />
                                </Campo>
                            ) : (
                                <Campo
                                    id="category_id"
                                    rotulo="Categoria"
                                    erro={errors.category_id}
                                >
                                    <NativeSelect
                                        id="category_id"
                                        name="category_id"
                                        vazio="Nenhuma"
                                        opcoes={opcoes.categorias}
                                        defaultValue={
                                            inicial?.category_id ?? ''
                                        }
                                    />
                                </Campo>
                            )}
                        </div>

                        {comDizimo && (
                            <fieldset className="grid gap-3 rounded-md border bg-muted/40 p-4">
                                <legend className="px-1 text-sm font-medium">
                                    Dízimo e oferta
                                </legend>
                                <p className="-mt-1 text-xs text-muted-foreground">
                                    Gera saídas separadas, na mesma conta,
                                    pessoa e datas desta entrada.
                                </p>

                                <input
                                    type="hidden"
                                    name="wants_tithe"
                                    value={dizimar ? '1' : '0'}
                                />
                                <div className="flex items-start gap-3">
                                    <Checkbox
                                        id="wants_tithe"
                                        checked={dizimar}
                                        onCheckedChange={(v) =>
                                            setDizimar(v === true)
                                        }
                                        className="mt-0.5 size-5"
                                    />
                                    <Label
                                        htmlFor="wants_tithe"
                                        className="grid gap-0.5 font-normal"
                                    >
                                        <span>
                                            Dizimar (
                                            {porcentagem(percentuais.dizimo)})
                                        </span>
                                        {dizimar && (
                                            <span className="text-muted-foreground">
                                                Dízimo:{' '}
                                                <strong className="text-foreground tabular-nums">
                                                    R${' '}
                                                    {formatarValor(valorDizimo)}
                                                </strong>
                                            </span>
                                        )}
                                    </Label>
                                </div>

                                <input
                                    type="hidden"
                                    name="wants_offering"
                                    value={ofertar ? '1' : '0'}
                                />
                                <div className="flex items-center gap-3">
                                    <Checkbox
                                        id="wants_offering"
                                        checked={ofertar}
                                        onCheckedChange={(v) =>
                                            setOfertar(v === true)
                                        }
                                        className="size-5"
                                    />
                                    <Label
                                        htmlFor="wants_offering"
                                        className="font-normal"
                                    >
                                        Ofertar
                                    </Label>
                                </div>

                                {ofertar && (
                                    <div className="grid gap-3 pl-8">
                                        <input
                                            type="hidden"
                                            name="offering_mode"
                                            value={modoOferta}
                                        />
                                        <ToggleGroup
                                            type="single"
                                            variant="outline"
                                            size="sm"
                                            value={modoOferta}
                                            onValueChange={(v) =>
                                                v &&
                                                setModoOferta(
                                                    v as 'percent' | 'value',
                                                )
                                            }
                                            className="w-fit"
                                        >
                                            <ToggleGroupItem
                                                value="percent"
                                                className="px-3 data-[state=on]:bg-primary/10"
                                            >
                                                Porcentagem
                                            </ToggleGroupItem>
                                            <ToggleGroupItem
                                                value="value"
                                                className="px-3 data-[state=on]:bg-primary/10"
                                            >
                                                Valor fixo
                                            </ToggleGroupItem>
                                        </ToggleGroup>

                                        {modoOferta === 'percent' ? (
                                            <Campo
                                                id="offering_percent"
                                                rotulo="Porcentagem da oferta"
                                                erro={errors.offering_percent}
                                                className="max-w-40"
                                            >
                                                <div className="relative">
                                                    <Input
                                                        id="offering_percent"
                                                        name="offering_percent"
                                                        type="number"
                                                        inputMode="decimal"
                                                        step="0.01"
                                                        min="0.01"
                                                        max="100"
                                                        value={percentualOferta}
                                                        onChange={(e) =>
                                                            setPercentualOferta(
                                                                e.target.value,
                                                            )
                                                        }
                                                        placeholder={String(
                                                            percentuais.oferta,
                                                        ).replace('.', ',')}
                                                        className="pr-8"
                                                    />
                                                    <span className="pointer-events-none absolute top-1/2 right-3 -translate-y-1/2 text-sm text-muted-foreground">
                                                        %
                                                    </span>
                                                </div>
                                            </Campo>
                                        ) : (
                                            <Campo
                                                id="offering_value"
                                                rotulo="Valor da oferta"
                                                erro={errors.offering_value}
                                                className="max-w-48"
                                            >
                                                <ValorInput
                                                    id="offering_value"
                                                    name="offering_value"
                                                    required
                                                    onMudar={setValorOferta}
                                                />
                                            </Campo>
                                        )}

                                        <p className="text-sm text-muted-foreground">
                                            Oferta:{' '}
                                            <strong className="text-foreground tabular-nums">
                                                R${' '}
                                                {formatarValor(valorDaOferta)}
                                            </strong>
                                            {modoOferta === 'value' &&
                                                valorDaOferta > entrada && (
                                                    <span className="ml-2 text-destructive">
                                                        maior que a entrada
                                                    </span>
                                                )}
                                        </p>
                                    </div>
                                )}
                            </fieldset>
                        )}

                        <div className="grid gap-4 sm:grid-cols-3">
                            <Campo
                                id="competency_date"
                                rotulo="Competência"
                                erro={errors.competency_date}
                            >
                                <Input
                                    id="competency_date"
                                    name="competency_date"
                                    type="date"
                                    defaultValue={
                                        inicial?.competency_date ??
                                        primeiroDiaDoMes()
                                    }
                                    required
                                />
                            </Campo>
                            {!transferencia && (
                                <>
                                    <Campo
                                        id="due_date"
                                        rotulo="Vencimento"
                                        erro={errors.due_date}
                                    >
                                        <Input
                                            id="due_date"
                                            name="due_date"
                                            type="date"
                                            defaultValue={
                                                inicial?.due_date ?? ''
                                            }
                                        />
                                    </Campo>
                                    <Campo
                                        id="paid_at"
                                        rotulo={
                                            tipo === 'income'
                                                ? 'Recebimento'
                                                : 'Pagamento'
                                        }
                                        erro={errors.paid_at}
                                    >
                                        <Input
                                            id="paid_at"
                                            name="paid_at"
                                            type="date"
                                            defaultValue={
                                                lancamento?.paid_at ?? ''
                                            }
                                        />
                                    </Campo>
                                </>
                            )}
                        </div>

                        {!transferencia && (
                            <div className="grid grid-cols-2 gap-4">
                                <Campo
                                    id="installment_number"
                                    rotulo="Parcela atual"
                                    erro={errors.installment_number}
                                >
                                    <Input
                                        id="installment_number"
                                        name="installment_number"
                                        type="number"
                                        inputMode="numeric"
                                        min={1}
                                        defaultValue={
                                            lancamento?.installment_number ?? ''
                                        }
                                    />
                                </Campo>
                                <Campo
                                    id="installment_total"
                                    rotulo="Total de parcelas"
                                    erro={errors.installment_total}
                                >
                                    <Input
                                        id="installment_total"
                                        name="installment_total"
                                        type="number"
                                        inputMode="numeric"
                                        min={1}
                                        defaultValue={
                                            lancamento?.installment_total ?? ''
                                        }
                                    />
                                </Campo>
                            </div>
                        )}

                        <Campo
                            id="notes"
                            rotulo="Observações"
                            erro={errors.notes}
                        >
                            <Textarea
                                id="notes"
                                name="notes"
                                rows={2}
                                defaultValue={lancamento?.notes ?? ''}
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
                            Salvar
                        </Button>
                    </AcoesModal>
                </>
            )}
        </Formulario>
    );
}

function primeiroDiaDoMes(): string {
    const d = new Date();

    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-01`;
}
