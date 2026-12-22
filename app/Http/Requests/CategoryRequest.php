<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
{
    /** A permissão é conferida pelo middleware can: da rota. */
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $atual = $this->route('category')?->id;

        return [
            'name' => ['required', 'string', 'max:255'],
            // Categoria não pode ser pai de si mesma.
            'parent_id' => ['nullable', 'exists:categories,id', ...($atual ? [Rule::notIn([$atual])] : [])],
            'active' => ['boolean'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['name' => 'nome', 'parent_id' => 'categoria pai', 'active' => 'ativa'];
    }
}
