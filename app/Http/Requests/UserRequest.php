<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserRequest extends FormRequest
{
    /** A permissão é conferida pelo middleware can: da rota. */
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $usuario = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email:rfc,filter', 'max:255', Rule::unique('users', 'email')->ignore($usuario?->id)],
            // Ao editar, senha em branco mantém a atual.
            'password' => [$usuario ? 'nullable' : 'required', 'string', 'min:8'],
            'person_id' => ['nullable', 'exists:people,id'],
            'roles' => ['array'],
            'roles.*' => ['exists:roles,name'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['name' => 'nome', 'email' => 'e-mail', 'password' => 'senha', 'person_id' => 'pessoa', 'roles' => 'papéis'];
    }
}
