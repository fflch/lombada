<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCollectedBarcodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'barcodes' => 'required|string|max:50000',
        ];
    }

    public function messages(): array
    {
        return [
            'barcodes.required' => 'Insira pelo menos um código de barras.',
        ];
    }
}
