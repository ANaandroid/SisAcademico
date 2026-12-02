<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\File;

class SilaboRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['archivo' => ['required', File::types(['pdf'])->max(10 * 1024)]];
    }

    public function messages(): array
    {
        return [
            'archivo.required' => 'Elija el archivo PDF del sílabo.',
            'archivo.mimes' => 'El sílabo debe ser un archivo PDF.',
            'archivo.max' => 'El PDF no debe pasar de 10 MB.',
        ];
    }
}
