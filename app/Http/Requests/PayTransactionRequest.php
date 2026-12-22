<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PayTransactionRequest extends FormRequest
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
            'amount' => ['required', 'regex:/^\d{1,3}(\.\d{3})*,\d{2}$/'],
            'paid_at' => ['required', 'date'],
            'account_id' => ['required', 'exists:accounts,id'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['amount' => 'valor pago', 'paid_at' => 'data de pagamento', 'account_id' => 'conta'];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['amount.regex' => 'Informe o valor no formato 1.234,56.'];
    }
}
