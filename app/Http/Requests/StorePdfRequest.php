<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePdfRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'tipo' => 'required|string|in:classificacao-a5,classificacao-a4,code128,obras-raras,lombada,avulsa',
            'sequencia_inicial' => 'required_if:tipo,code128|integer|min:1',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'tipo.required' => 'O tipo de etiqueta é obrigatório.',
            'tipo.in' => 'O tipo de etiqueta selecionado é inválido.',
            'sequencia_inicial.required_if' => 'Informe o número inicial da sequência.',
            'sequencia_inicial.integer' => 'O número inicial deve ser um valor inteiro.',
            'sequencia_inicial.min' => 'O número inicial deve ser maior que zero.',
        ];
    }
}
