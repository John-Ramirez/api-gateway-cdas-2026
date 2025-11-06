<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GestionarVehiculoRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // La autenticación se maneja con el middleware auth:api
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'data' => 'required|string', // Acepta string JSON en form-data
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'data.required' => 'El campo data es obligatorio.',
            'data.string' => 'El campo data debe ser una cadena JSON válida.',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Si data viene como array (cuando se envía como JSON directamente), convertirlo a string
        if ($this->has('data') && is_array($this->input('data'))) {
            $this->merge([
                'data' => json_encode($this->input('data'))
            ]);
        }
    }
}
