<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileSectorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'setor' => [
                'required',
                'string',
                Rule::in(array_values(array_diff(User::SECTORS, ['ADMIN']))),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'setor.required' => 'O setor é obrigatório.',
            'setor.in' => 'O setor informado é inválido.',
        ];
    }
}
