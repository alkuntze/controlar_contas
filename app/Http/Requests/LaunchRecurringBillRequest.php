<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Lançamento (saída) gerado a partir de uma conta recorrente: "Lançar este mês". */
class LaunchRecurringBillRequest extends FormRequest
{
    /** A permissão (create_transactions) é conferida pelo middleware can: da rota. */
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'description' => ['required', 'string', 'max:255'],
            'person_id' => ['nullable', 'exists:people,id'],
            'account_id' => ['required', 'exists:accounts,id'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'competency_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date'],
            'paid_at' => ['nullable', 'date'],
            'installment_number' => ['nullable', 'integer', 'min:1'],
            'installment_total' => ['nullable', 'integer', 'min:1'],
            'amount' => ['required', 'regex:/^\d{1,3}(\.\d{3})*,\d{2}$/'],
            'notes' => ['nullable', 'string'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'description' => 'descrição',
            'person_id' => 'pessoa',
            'account_id' => 'conta',
            'category_id' => 'categoria',
            'competency_date' => 'competência',
            'due_date' => 'vencimento',
            'paid_at' => 'pagamento',
            'installment_number' => 'parcela atual',
            'installment_total' => 'total de parcelas',
            'amount' => 'valor',
            'notes' => 'observações',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['amount.regex' => 'Informe o valor no formato 1.234,56.'];
    }
}
