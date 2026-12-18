<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreClassificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'codigos' => 'required|string|max:50000',
        ];
    }

    public function messages(): array
    {
        return [
            'codigos.required' => 'Insira pelo menos um código de classificação.',
        ];
    }
}
