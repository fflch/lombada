<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTombosBffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->user()?->isAdmin();
    }

    public function rules(): array
    {
        $tomboId = $this->route('tombo');
        if (is_object($tomboId)) {
            $tomboId = $tomboId->getKey();
        }

        return [
            'barcode' => [
                'required', 'string', 'max:100',
                Rule::unique('tombos_bff')->ignore($tomboId),
            ],
            'tombo' => 'nullable|string|max:100',
            'classificacao' => 'nullable|string|max:500',
            'titulo' => 'nullable|string|max:500',
        ];
    }

    public function messages(): array
    {
        return [
            'barcode.required' => 'O campo Barcode é obrigatório.',
            'barcode.unique' => 'Este Barcode já está cadastrado.',
            'barcode.max' => 'O Barcode deve ter no máximo 100 caracteres.',
            'tombo.max' => 'O Tombo deve ter no máximo 100 caracteres.',
            'classificacao.max' => 'A Classificação deve ter no máximo 500 caracteres.',
            'titulo.max' => 'O Título deve ter no máximo 500 caracteres.',
        ];
    }
}
