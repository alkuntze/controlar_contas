<?php

namespace App\Http\Requests;

use App\Support\Money;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Lançamento (Entrada, Saída ou Movimentação de conta). Ao criar uma Entrada, aceita
 * também dízimo e oferta automáticos (wants_tithe / wants_offering).
 */
class TransactionRequest extends FormRequest
{
    private const VALOR = 'regex:/^\d{1,3}(\.\d{3})*,\d{2}$/';

    /** A permissão é conferida pelo middleware can: da rota. */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Campos vazios do formulário chegam como "": tratam-se como não informados.
        $this->merge(collect($this->only([
            'person_id', 'destination_account_id', 'category_id', 'due_date', 'paid_at',
            'installment_number', 'installment_total', 'notes', 'offering_percent', 'offering_value', 'recurring_bill_id',
        ]))->map(fn ($v) => $v === '' ? null : $v)->all());

        // Sem forma escolhida, a oferta é por porcentagem (a padrão do formulário).
        if (! $this->filled('offering_mode')) {
            $this->merge(['offering_mode' => 'percent']);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $transferencia = $this->input('type') === 'transfer';
        $entrada = $this->input('type') === 'income';
        $ofertar = $entrada && $this->boolean('wants_offering');

        return [
            'type' => ['required', Rule::in(['income', 'expense', 'transfer'])],
            'person_id' => ['nullable', 'exists:people,id'],
            'account_id' => ['required', 'exists:accounts,id'],
            'destination_account_id' => [
                Rule::requiredIf($transferencia),
                'nullable',
                'exists:accounts,id',
                function (string $attribute, mixed $value, Closure $fail) use ($transferencia): void {
                    if ($transferencia && $value && (int) $value === (int) $this->input('account_id')) {
                        $fail('A conta de destino deve ser diferente da conta de origem.');
                    }
                },
            ],
            'category_id' => ['nullable', 'exists:categories,id'],
            // Só ao criar: o lançamento nasce de uma conta recorrente ("Lançar" no Painel).
            'recurring_bill_id' => ['nullable', 'exists:recurring_bills,id'],
            'description' => ['required', 'string', 'max:255'],
            'competency_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date'],
            'paid_at' => ['nullable', 'date'],
            'installment_number' => ['nullable', 'integer', 'min:1'],
            'installment_total' => ['nullable', 'integer', 'min:1'],
            'amount' => ['required', self::VALOR],
            'notes' => ['nullable', 'string'],
            'wants_tithe' => ['boolean'],
            'wants_offering' => ['boolean'],
            'offering_mode' => [Rule::requiredIf($ofertar), 'nullable', Rule::in(['percent', 'value'])],
            'offering_percent' => ['nullable', 'numeric', 'min:0.01', 'max:100'],
            'offering_value' => [
                Rule::requiredIf($ofertar && $this->input('offering_mode') === 'value'),
                'nullable',
                self::VALOR,
                function (string $attribute, mixed $value, Closure $fail): void {
                    if ($this->input('offering_mode') === 'value' && $value
                        && (Money::parse($value) ?? 0) > (Money::parse((string) $this->input('amount')) ?? 0)) {
                        $fail('O valor da oferta não pode ser maior que o valor da entrada.');
                    }
                },
            ],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'type' => 'tipo',
            'person_id' => 'pessoa',
            'account_id' => 'conta',
            'destination_account_id' => 'conta de destino',
            'category_id' => 'categoria',
            'description' => 'descrição',
            'competency_date' => 'competência',
            'due_date' => 'vencimento',
            'paid_at' => 'pagamento',
            'installment_number' => 'parcela atual',
            'installment_total' => 'total de parcelas',
            'amount' => 'valor',
            'notes' => 'observações',
            'offering_mode' => 'forma da oferta',
            'offering_percent' => 'porcentagem da oferta',
            'offering_value' => 'valor da oferta',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'amount.regex' => 'Informe o valor no formato 1.234,56.',
            'offering_value.regex' => 'Informe o valor no formato 1.234,56.',
        ];
    }

    /**
     * Colunas do lançamento. Movimentação entre contas não tem categoria, pessoa nem
     * vencimento e já nasce concluída (pagamento = a própria competência).
     *
     * @return array<string, mixed>
     */
    public function dados(): array
    {
        $dados = [
            ...$this->safe()->only([
                'type', 'person_id', 'account_id', 'category_id', 'description',
                'competency_date', 'due_date', 'paid_at', 'installment_number', 'installment_total', 'notes',
            ]),
            'amount' => Money::parse($this->validated('amount')),
            'destination_account_id' => null,
        ];

        if ($dados['type'] === 'transfer') {
            $dados = [
                ...$dados,
                'destination_account_id' => $this->validated('destination_account_id'),
                'category_id' => null,
                'person_id' => null,
                'due_date' => null,
                'paid_at' => $dados['competency_date'],
            ];
        }

        return $dados;
    }
}
