<?php

namespace App\Http\Requests;

use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;

class RecurringBillRequest extends FormRequest
{
    /** A permissão é conferida pelo middleware can: da rota. */
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'description' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'exists:categories,id'],
            'account_id' => ['nullable', 'exists:accounts,id'],
            'person_id' => ['nullable', 'exists:people,id'],
            // Valor no formato brasileiro (1.234,56), como a máscara do campo envia.
            'default_amount' => ['nullable', 'regex:/^\d{1,3}(\.\d{3})*,\d{2}$/'],
            'due_day' => ['required', 'integer', 'between:1,31'],
            'installment_total' => ['nullable', 'integer', 'min:1'],
            'installment_start' => ['nullable', 'integer', 'min:1'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'active' => ['boolean'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'description' => 'descrição',
            'category_id' => 'categoria',
            'account_id' => 'conta de pagamento',
            'person_id' => 'pessoa',
            'default_amount' => 'valor padrão',
            'due_day' => 'dia de vencimento',
            'installment_total' => 'total de parcelas',
            'installment_start' => 'parcela inicial',
            'start_date' => 'início',
            'end_date' => 'fim',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['default_amount.regex' => 'Informe o valor no formato 1.234,56.'];
    }

    /** Dados prontos para gravar (valor convertido para número). */
    public function dados(): array
    {
        $dados = $this->validated();
        $dados['default_amount'] = Money::parse($dados['default_amount'] ?? null);

        return $dados;
    }
}
