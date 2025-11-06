<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GestionVehiculoRequest extends FormRequest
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
            'nit' => 'sometimes|nullable|exists:api_users.usuarios_externos,numero_documento',
            'tipo_ciclo' => ['required', Rule::in([1, 2, 3])],
            'dia_semana' => ['required', Rule::in([1, 2, 3, 4, 5, 6, 7])],
            'controlador' => 'required|regex:/^[a-zA-ZÁÉÍÓÚáéíóúÜüÑñ0-9\.\-_\s]*$/|max:50',
            'inspector_realiza_prueba' => 'sometimes|nullable|numeric',
            'vr_pef_ltoe' => 'required|numeric',
            'numero_serie_banco' => 'nullable|regex:/^[a-zA-Z0-9\-_.\/\s]*$/|max:30',
            'numero_serie_fisico' => 'required|regex:/^[a-zA-Z0-9\-_.\/\s]*$/|max:30',
            'numero_serie_electronico' => 'nullable|regex:/^[a-zA-Z0-9\-_.\/\s]*$/|max:30',
            'marca_equipo' => 'required|regex:/^[a-zA-Z0-9\-]*$/',
            'fecha_resolucion' => 'nullable|date',
            'numero_resolucion' => 'nullable|string|max:100',
            'valor_span_bajo_hc' => 'nullable|numeric',
            'resultado_de_vr_span_bajo_hc' => 'nullable|numeric',
            'valor_span_bajo_co' => 'nullable|numeric|max:100',
            'resultado_de_vr_span_bajo_co' => 'nullable|numeric|max:100',
            'valor_span_bajo_co2' => 'nullable|numeric|max:100',
            'resultado_de_vr_span_bajo_co2' => 'nullable|numeric|max:100',
            'valor_span_alto_hc' => 'nullable|numeric',
            'resultado_de_vr_span_alto_hc' => 'nullable|numeric',
            'valor_span_alto_co' => 'nullable|numeric|max:100',
            'resultado_de_vr_span_alto_co' => 'nullable|numeric|max:100',
            'valor_span_alto_co2' => 'nullable|numeric|max:100',
            'resultado_de_vr_span_alto_co2' => 'nullable|numeric|max:100',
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
            'nit.exists' => 'El campo nit ingresado no existe.',
            'tipo_ciclo.required' => 'El campo tipo_ciclo es obligatorio.',
            'tipo_ciclo.in' => 'El campo tipo_ciclo debe ser 1, 2 o 3.',
            'dia_semana.required' => 'El campo dia_semana es obligatorio.',
            'dia_semana.in' => 'El campo dia_semana debe ser un número del 1 al 7.',
            'controlador.required' => 'El campo controlador es obligatorio.',
            'controlador.regex' => 'El campo controlador contiene caracteres no permitidos.',
            'controlador.max' => 'El campo controlador no puede tener más de 50 caracteres.',
            'vr_pef_ltoe.required' => 'El campo vr_pef_ltoe es obligatorio.',
            'vr_pef_ltoe.numeric' => 'El campo vr_pef_ltoe debe ser numérico.',
            'numero_serie_fisico.required' => 'El campo numero_serie_fisico es obligatorio.',
            'numero_serie_fisico.regex' => 'El campo numero_serie_fisico contiene caracteres no permitidos.',
            'marca_equipo.required' => 'El campo marca_equipo es obligatorio.',
            'marca_equipo.regex' => 'El campo marca_equipo contiene caracteres no permitidos.',
        ];
    }
}
