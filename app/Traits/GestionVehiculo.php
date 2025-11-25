<?php

namespace App\Traits;

use Illuminate\Http\Response;
use App\Models\UsuariosExternos;
use Illuminate\Support\Facades\Validator;
use App\Models\Clase;
use App\Models\Linea;
use App\Models\Marca;
use App\Models\ModoTransporte;
use App\Models\TipoServicio;
use App\Models\TipoDocumento;
use App\Models\TipoCombustible;
use App\Models\Vehiculo;
use App\Models\Diccionario;
use App\Models\ListaCda;
use App\Models\Transmision;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;
use App\Rules\MultipleDateFormats;
use Illuminate\Support\Facades\Log;


trait GestionVehiculo
{
    /**
     * Valida los datos de un vehículo
     * 
     * @param array $data Datos a validar
     * @return \Illuminate\Contracts\Validation\Validator
     */
    protected function validarDatosVehiculo(array $data)
    {
        return Validator::make($data, [
            'nit' => ['sometimes', 'nullable'],
            'tipo_ciclo' => ['required', Rule::in([1, 2, 3])],
            'dia_semana' => ['required', Rule::in([1, 2, 3, 4, 5, 6, 7])],
            'controlador' => 'required|regex:/^[a-zA-ZÁÉÍÓÚáéíóúÜüÑñ0-9\.\-_\s]*$/|max:50',
            'inspector_realiza_prueba' => 'sometimes|numeric',
            'vr_pef_ltoe' => 'required|numeric',
            'numero_serie_banco' => 'nullable|regex:/^[a-zA-Z0-9\-_.\/\s]*$/|max:30',
            'numero_serie_fisico' => 'required|regex:/^[a-zA-Z0-9\-_.\/\s]*$/|max:30',
            'numero_serie_electronico' => 'nullable|regex:/^[a-zA-Z0-9\-_.\/\s]*$/|max:30',
            'marca_equipo' => 'required|regex:/^[a-zA-Z0-9\-_ ]*$/',
            'fecha_resolucion' => ['nullable', 'date', new MultipleDateFormats(['Y-m-d', 'd/m/Y', 'd-m-Y', 'Y/m/d'])],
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
            'valor_primer_punto_linealidad' => 'nullable|numeric',
            'resultado_primer_punto_linealidad' => 'nullable|numeric',
            'valor_segundo_punto_linealidad' => 'nullable|numeric',
            'resultado_segundo_punto_linealidad' => 'nullable|numeric',
            'valor_tercer_punto_linealidad' => 'nullable|numeric',
            'resultado_tercer_punto_linealidad' => 'nullable|numeric',
            'valor_cuarto_punto_linealidad' => 'nullable|numeric',
            'resultado_cuarto_punto_linealidad' => 'nullable|numeric',
            'fecha_hora_ultima_verificacion_ajuste' => ['date', 'required', new MultipleDateFormats(['Y-m-d H:i:s', 'Y/m/d H:i:s'])],
            'nombre_software' => 'required',
            'version_software' => 'required',
            'localidad_operativo' => ['sometimes', 'numeric'],
            'numero_consecutivo_prueba' => 'numeric|required',
            'fecha_hora_inicio_prueba' => ['required', new MultipleDateFormats(['Y-m-d H:i:s', 'Y/m/d H:i:s'])],
            'fecha_hora_final_prueba' => ['date', 'required', new MultipleDateFormats(['Y-m-d H:i:s', 'Y/m/d H:i:s'])],
            'fecha_hora_aborto_prueba' => ['nullable', 'date', new MultipleDateFormats(['Y-m-d H:i:s', 'Y/m/d H:i:s'])],
            'metodo_medicion_temperatura_motor' => ['required', Rule::in([1, 2, 3])],
            'temperatura_ambiente' => 'required|numeric',
            'humedad_relativa' => 'required|numeric',
            'causal_aborto_analisis' => ['nullable', Rule::in([1, 2, 3, 4, 5])],
            'nombre_razon_social_propietario' => 'sometimes',
            'numero_documento' => 'sometimes',
            'direccion' => 'sometimes',
            'telefono' => 'sometimes',
            'telefono_cda' => 'sometimes|nullable|regex:/^[0-9+\-\s\(\)]*$/',
            'ano_modelo' => 'required|integer',
            'cilindraje' => 'required|numeric|max:99999',
            'diseno' => ['nullable', Rule::in([1, 2])],
            'tipo_motor' => ['nullable', Rule::in([1, 2])],
            'numero_motor' => 'required',
            'numero_vin_serie' => 'sometimes|nullable|max:99999999999999999|regex:/^[a-zA-Z0-9-* ]*$/',
            'numero_licencia_transito' => 'sometimes|max:9999999999999999',
            'kilometraje' => ['required', 'regex:/^([0-9]{1,7}|N\/R|NR)$/'],
            'fugas_tubo_escape' => ['required', Rule::in(["Si", "No", "si", "no", "SI", "NO"])],
            'fugas_silenciador' => ['required', Rule::in(["Si", "No", "si", "no", "SI", "NO"])],
            'accesorios_deformaciones_obstrucciones_tubo_escape' => ['nullable',Rule::requiredIf(function () use ($data) {return $data['tipo_ciclo'] != 3;}), Rule::in(["Si", "No", "si", "no", "SI", "NO"])],
            'ausencia_tapa_combustible_fugas' => ['required', Rule::in(["Si", "No", "si", "no", "SI", "NO"])],
            'ausencia_mal_estado_filtro_aire' => ['nullable',Rule::requiredIf(function () use ($data) {return $data['tipo_ciclo'] != 3;}), Rule::in(["Si", "No", "si", "no", "SI", "NO"])],
            'ausencia_tapa_aceite_fugas_aceite' => ['required', Rule::in(["Si", "No", "si", "no", "SI", "NO"])],
            'salidas_adicionales_diseno' => ['nullable', Rule::in(["Si", "No", "si", "no", "SI", "NO"])],
            'pcv' => ['nullable', Rule::in(["Si", "No", "si", "no", "SI", "NO"])],
            'presencia_humo_negro_azul' => ['nullable', Rule::in(["Si", "No", "si", "no", "SI", "NO"])],
            'dispositivos_alteran_rpm' => ['nullable', Rule::in(["Si", "No", "si", "no", "SI", "NO"])],
            'revoluciones_inestables' => ['required', Rule::in(["Si", "No", "si", "no", "SI", "NO"])],
            'falla_sistema_refrigeracion' => ['nullable', Rule::in(["Si", "No", "si", "no", "SI", "NO"])],
            'indicacion_mal_funcionamiento_motor' => ['nullable', Rule::in(["Si", "No", "si", "no", "SI", "NO"])],
            'sistema_control_velocidad_motor' => ['nullable', Rule::in(["Si", "No", "si", "no", "SI", "NO"])],
            'falla_temperatura_motor' => ['nullable', Rule::in(["Si", "No", "si", "no", "SI", "NO"])],
            'inestabilidad_durante_ciclos_medicion' => ['nullable', Rule::in(["Si", "No", "si", "no", "SI", "NO"])],
            'diferencias_aritmeticas' => ['nullable', Rule::in(["Si", "No", "si", "no", "SI", "NO"])],
            'generadores_ruido' => ['nullable', Rule::in(["Si", "No", "si", "no", "SI", "NO"])],
            'temperatura_inicial_motor' => 'nullable|numeric',
            'temperatura_motor' => 'nullable|numeric',
            'temperatura_final_motor' => 'nullable|numeric',
            'velocidad_no_alcanzada_5_seg' => ['nullable', Rule::in(["Si", "No", "si", "no", "SI", "NO"])],
            'rpm_velocidad_gobernada' => 'nullable|numeric',
            'falla_subita_motor' => ['nullable', Rule::in(["Si", "No", "si", "no", "SI", "NO"])],
            'rpm_ralenti' => [
                'nullable',
                'numeric',
                function ($attribute, $value, $fail) use (&$data) {
                    // Si el valor es "NaN", reemplázalo con null
                    if ($value === "NaN") {
                        $data[$attribute] = null;
                    }
                }
            ],
            'rpm_ralenti_ciclo0' => 'nullable|numeric',
            'numero_resolucion' => 'nullable|regex:/^[a-zA-Z0-9-]*$/|max:12',
            'resultado_ciclo_preliminar' => 'nullable|numeric|max:100',
            'rpm_gobernada_ciclo_preliminar' => 'nullable|numeric',
            'resultado_opacidad_primer_ciclo' => 'nullable|numeric|max:100',
            'rpm_gobernada_primer_ciclo' => 'nullable|numeric',
            'resultado_opacidad_segundo_ciclo' => 'nullable|numeric|max:100',
            'rpm_gobernada_segundo_ciclo' => 'nullable|numeric',
            'resultado_opacidad_tercer_ciclo' => 'nullable|numeric|max:100',
            'rpm_gobernada_tercer_ciclo' => 'nullable|numeric',
            'resultado_final' => 'nullable|numeric|max:100',
            'hc_ralenti' => 'nullable|numeric',
            'co_ralenti' => 'nullable|numeric|max:100',
            'co2_ralenti' => 'nullable|numeric|max:100',
            'o2_ralenti' => 'nullable|numeric|max:100',
            'rpm_crucero' => 'nullable|numeric',
            'hc_crucero' => 'nullable|numeric',
            'co_crucero' => 'nullable|numeric|max:100',
            'co2_crucero' => 'nullable|numeric|max:100',
            'o2_crucero' => 'nullable|numeric|max:100',
            'presencia_dilucion' => ['nullable', Rule::in(["Si", "No", "si", "no", "SI", "NO"])],
            'tecnico_mecanica' => ['nullable', Rule::in(["Si", "No", "si", "no", "SI", "NO"])],
            'causa_rechazo' => [
                'nullable',
                function ($attribute, $value, $fail) use (&$data) {
                    // Si el valor es null, se convierte en un arreglo con valor [0]
                    if (is_null($value)) {
                        $data[$attribute] = [0];
                        $value = [0];
                    }
                    
                    // Verifica si el valor es un número o un arreglo
                    if (!is_array($value) && !is_int($value)) {
                        $fail("El campo $attribute debe ser un número o un arreglo de números.");
                    }
                    
                    // Si es un número, valida que esté entre 0 y 53
                    if (is_int($value) && ($value < 0 || $value > 53)) {
                        $fail("El campo $attribute debe estar entre 0 y 53.");
                    }
                    
                    // Si es un arreglo, valida cada valor dentro del rango
                    if (is_array($value)) {
                        foreach ($value as $item) {
                            if (!is_int($item) || $item < 0 || $item > 53) {
                                $fail("Cada valor en el campo $attribute debe estar entre 0 y 53.");
                            }
                        }
                    }
                }
            ],
            'causa_rechazo.*' => ['integer', 'between:0,53'],
            'concepto_tecnico_vehiculo' => ['required', Rule::in([1, 2, 3])],
            'fecha_actualizacion_equipo' => 'date|required',
            'ciudad' => 'sometimes|numeric',
            'clase' => ['required', 'numeric'],
            'combustible' => ['required', 'numeric'],
            'linea' => 'required|numeric',
            'marca' => ['required', 'numeric'],
            'modo_transporte' => ['nullable', 'numeric'],
            'servicio' => ['nullable', 'numeric'],
            'tipo_documento' => ['sometimes'],
            'cda' => ['nullable'],
            'fecha_tecnico_mecanica' => ['date', 'nullable', new MultipleDateFormats(['Y-m-d', 'Y/m/d'])],
            'potencia_motor' => ['nullable', 'regex:/^([0-9]+|N\/R|NR)$/'],
            'fecha_citacion' => ['nullable', 'sometimes', new MultipleDateFormats(['Y-m-d', 'Y/m/d'])],
            'radicado_forest' => 'nullable',
            'tipo_operativo' => 'sometimes|numeric',
            'proveniencia' => ['nullable', Rule::in([211, 212])],
            'inmovilizacion' => ['nullable', Rule::in([0, 1])],
            'numero_ejes' => 'nullable|numeric',
            'capacidad' => ['nullable', 'regex:/^(\d+|N\/R)$/'],
            'resultado_densidad_preliminar' => 'nullable|numeric',
            'resultado_densidad_primer_ciclo' => 'nullable|numeric',
            'resultado_densidad_segundo_ciclo' => 'nullable|numeric',
            'resultado_densidad_tercer_ciclo' => 'nullable|numeric',
            'resultado_final_densidad' => 'nullable|numeric',
            'placa_agente' => 'nullable',
            'codigo_comparendo' => 'nullable',
            'id_visita' => 'nullable',
            'id_sede' => 'nullable|integer',
        ],[
            // Mensajes personalizados para evitar mensajes genéricos
            'numeric' => 'El campo :attribute debe ser un número. Valor recibido: :input',
            'required' => 'El campo :attribute es obligatorio y no fue proporcionado',
            'integer' => 'El campo :attribute debe ser un número entero. Valor recibido: :input',
            'date' => 'El campo :attribute debe ser una fecha válida. Valor recibido: :input',
            'regex' => 'El campo :attribute no cumple con el formato requerido. Valor recibido: :input',
            'max' => 'El campo :attribute no puede ser mayor a :max. Valor recibido: :input',
            'in' => 'El campo :attribute debe ser uno de los valores permitidos. Valor recibido: :input',
            'date_format' => 'El campo :attribute no corresponde con el formato de fecha descrito en la hoja de convenciones :format. Valor recibido: :input',
            'numero_serie_banco.max' => 'El campo número de serie del banco no puede tener más de 30 caracteres.',
            'numero_serie_fisico.max' => 'El campo número de serie físico no puede tener más de 30 caracteres.',
            'numero_serie_electronico.max' => 'El campo número de serie electrónico no puede tener más de 30 caracteres.',
            'marca_equipo.regex' => 'El campo marca de equipo solo puede contener letras, números, espacios, guiones y rayas al piso.'
        ]);
    }

    public function gestionVehiculo($dataJson,$bWebService = false,$sRutaJson = '',$clientId = null)
    {
        $datos = json_decode($dataJson,true);
        
        // Validar que el JSON se decodificó correctamente
        if (json_last_error() !== JSON_ERROR_NONE) {
            return response()->json([
                'name' => 'Error',
                'state' => 'error',
                'message' => 'El JSON enviado no es válido. Error: ' . json_last_error_msg(),
                'aErrores' => ['El formato del JSON es incorrecto']
            ]);
        }
        
        // Validar que se recibieron datos
        if (empty($datos) || !is_array($datos)) {
            return response()->json([
                'name' => 'Error',
                'state' => 'error',
                'message' => 'No se recibieron datos válidos para procesar',
                'aErrores' => ['El array de datos está vacío o no es válido']
            ]);
        }
        
        //Storage::disk('public')->put('transmisionDatos/envioVehiculos'.date('YmdHis').'.json', response()->json($datos));
        
        $aErrores = array();
        $aInsert = array();
        $oTransmision = new Transmision;
        $bCda = false;

        //Log::logConsultar(Auth()->user()->id, 'fuentes');
        foreach($datos as $key=>$data){

            try{
                $sIndiceFila = $bWebService ? $key+1 : $key+2;
                //var_dump($data);
                if(isset($data['tipo_ciclo']) && in_array($data['tipo_ciclo'],array(1,2,3))){
                    $data = $this->limpiarCiclo($data);
                }
                // Limpiar y transformar los datos antes del procesamiento
                $data = $this->limpiarDatosParaInsercion($data);

                $validator = Validator::make($data, [
                    'nit' => ['sometimes', 'nullable'],
                    'tipo_ciclo' => ['required', Rule::in([1, 2, 3])],
                    'dia_semana' => ['required', Rule::in([1, 2, 3, 4, 5, 6, 7])],
                    'controlador' => 'required|regex:/^[a-zA-ZÁÉÍÓÚáéíóúÜüÑñ0-9\.\-_\s]*$/|max:50',
                    'inspector_realiza_prueba' => 'sometimes|numeric',
                    'vr_pef_ltoe' => 'required|numeric',
                    'numero_serie_banco' => 'nullable|regex:/^[a-zA-Z0-9\-_.\/\s]*$/|max:30',
                    'numero_serie_fisico' => 'required|regex:/^[a-zA-Z0-9\-_.\/\s]*$/|max:30',
                    'numero_serie_electronico' => 'nullable|regex:/^[a-zA-Z0-9\-_.\/\s]*$/|max:30',
                    'marca_equipo' => 'required|regex:/^[a-zA-Z0-9\-_ ]*$/',
                    'fecha_resolucion' => ['nullable', 'date', new MultipleDateFormats(['Y-m-d', 'd/m/Y', 'd-m-Y', 'Y/m/d'])],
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
                    'valor_primer_punto_linealidad' => 'nullable|numeric',
                    'resultado_primer_punto_linealidad' => 'nullable|numeric',
                    'valor_segundo_punto_linealidad' => 'nullable|numeric',
                    'resultado_segundo_punto_linealidad' => 'nullable|numeric',
                    'valor_tercer_punto_linealidad' => 'nullable|numeric',
                    'resultado_tercer_punto_linealidad' => 'nullable|numeric',
                    'valor_cuarto_punto_linealidad' => 'nullable|numeric',
                    'resultado_cuarto_punto_linealidad' => 'nullable|numeric',
                    'fecha_hora_ultima_verificacion_ajuste' => ['date', 'required', new MultipleDateFormats(['Y-m-d H:i:s', 'Y/m/d H:i:s'])],
                    'nombre_software' => 'required',
                    'version_software' => 'required',
                    'localidad_operativo' => ['sometimes', 'numeric'],
                    'numero_consecutivo_prueba' => 'numeric|required',
                    'fecha_hora_inicio_prueba' => ['required', new MultipleDateFormats(['Y-m-d H:i:s', 'Y/m/d H:i:s'])],
                    'fecha_hora_final_prueba' => ['date', 'required', new MultipleDateFormats(['Y-m-d H:i:s', 'Y/m/d H:i:s'])],
                    'fecha_hora_aborto_prueba' => ['nullable', 'date', new MultipleDateFormats(['Y-m-d H:i:s', 'Y/m/d H:i:s'])],
                    'metodo_medicion_temperatura_motor' => ['required', Rule::in([1, 2, 3])],
                    'temperatura_ambiente' => 'required|numeric',
                    'humedad_relativa' => 'required|numeric',
                    'causal_aborto_analisis' => ['nullable', Rule::in([1, 2, 3, 4, 5])],
                    'nombre_razon_social_propietario' => 'sometimes',
                    'numero_documento' => 'sometimes',
                    'direccion' => 'sometimes',
                    'telefono' => 'sometimes',
                    'telefono_cda' => 'sometimes|nullable|regex:/^[0-9+\-\s\(\)]*$/',
                    'ano_modelo' => 'required|integer',
                    'cilindraje' => 'required|numeric|max:99999',
                    'diseno' => ['nullable', Rule::in([1, 2])],
                    'tipo_motor' => ['nullable', Rule::in([1, 2])],
                    'numero_motor' => 'required',
                    'numero_vin_serie' => 'sometimes|nullable|max:99999999999999999|regex:/^[a-zA-Z0-9-* ]*$/',
                    'numero_licencia_transito' => 'sometimes|max:9999999999999999',
                    'kilometraje' => ['required', 'regex:/^([0-9]{1,7}|N\/R|NR)$/'],
                    'fugas_tubo_escape' => ['required', Rule::in(["Si", "No", "si", "no", "SI", "NO"])],
                    'fugas_silenciador' => ['required', Rule::in(["Si", "No", "si", "no", "SI", "NO"])],
                    'accesorios_deformaciones_obstrucciones_tubo_escape' => ['nullable',Rule::requiredIf(function () use ($data) {return $data['tipo_ciclo'] != 3;}), Rule::in(["Si", "No", "si", "no", "SI", "NO"])],
                    // 'accesorios_deformaciones_obstrucciones_tubo_escape' => ['required', Rule::in(["Si", "No", "si", "no", "SI", "NO"])],
                    'ausencia_tapa_combustible_fugas' => ['required', Rule::in(["Si", "No", "si", "no", "SI", "NO"])],
                    'ausencia_mal_estado_filtro_aire' => ['nullable',Rule::requiredIf(function () use ($data) {return $data['tipo_ciclo'] != 3;}), Rule::in(["Si", "No", "si", "no", "SI", "NO"])],
                    // 'ausencia_mal_estado_filtro_aire' => ['required', Rule::in(["Si", "No", "si", "no", "SI", "NO"])],
                    'ausencia_tapa_aceite_fugas_aceite' => ['required', Rule::in(["Si", "No", "si", "no", "SI", "NO"])],
                    'salidas_adicionales_diseno' => ['nullable', Rule::in(["Si", "No", "si", "no", "SI", "NO"])],
                    'pcv' => ['nullable', Rule::in(["Si", "No", "si", "no", "SI", "NO"])],
                    'presencia_humo_negro_azul' => ['nullable', Rule::in(["Si", "No", "si", "no", "SI", "NO"])],
                    'dispositivos_alteran_rpm' => ['nullable', Rule::in(["Si", "No", "si", "no", "SI", "NO"])],
                    'revoluciones_inestables' => ['required', Rule::in(["Si", "No", "si", "no", "SI", "NO"])],
                    'falla_sistema_refrigeracion' => ['nullable', Rule::in(["Si", "No", "si", "no", "SI", "NO"])],
                    'indicacion_mal_funcionamiento_motor' => ['nullable', Rule::in(["Si", "No", "si", "no", "SI", "NO"])],
                    'sistema_control_velocidad_motor' => ['nullable', Rule::in(["Si", "No", "si", "no", "SI", "NO"])],
                    'falla_temperatura_motor' => ['nullable', Rule::in(["Si", "No", "si", "no", "SI", "NO"])],
                    'inestabilidad_durante_ciclos_medicion' => ['nullable', Rule::in(["Si", "No", "si", "no", "SI", "NO"])],
                    'diferencias_aritmeticas' => ['nullable', Rule::in(["Si", "No", "si", "no", "SI", "NO"])],
                    'generadores_ruido' => ['nullable', Rule::in(["Si", "No", "si", "no", "SI", "NO"])],
                    'temperatura_inicial_motor' => 'nullable|numeric',
                    'temperatura_motor' => 'nullable|numeric',
                    'temperatura_final_motor' => 'nullable|numeric',
                    'velocidad_no_alcanzada_5_seg' => ['nullable', Rule::in(["Si", "No", "si", "no", "SI", "NO"])],
                    'rpm_velocidad_gobernada' => 'nullable|numeric',
                    'falla_subita_motor' => ['nullable', Rule::in(["Si", "No", "si", "no", "SI", "NO"])],
                    'rpm_ralenti' => [
                        'nullable',
                        'numeric',
                        function ($attribute, $value, $fail) use (&$request) {
                            // Si el valor es "NaN", reemplázalo con null
                            if ($value === "NaN") {
                                $request->merge([$attribute => null]);
                            }
                        }
                    ],
                    'rpm_ralenti_ciclo0' => 'nullable|numeric',
                    'numero_resolucion' => 'nullable|regex:/^[a-zA-Z0-9-]*$/|max:12',
                    'resultado_ciclo_preliminar' => 'nullable|numeric|max:100',
                    'rpm_gobernada_ciclo_preliminar' => 'nullable|numeric',
                    'resultado_opacidad_primer_ciclo' => 'nullable|numeric|max:100',
                    'rpm_gobernada_primer_ciclo' => 'nullable|numeric',
                    'resultado_opacidad_segundo_ciclo' => 'nullable|numeric|max:100',
                    'rpm_gobernada_segundo_ciclo' => 'nullable|numeric',
                    'resultado_opacidad_tercer_ciclo' => 'nullable|numeric|max:100',
                    'rpm_gobernada_tercer_ciclo' => 'nullable|numeric',
                    'resultado_final' => 'nullable|numeric|max:100',
                    'hc_ralenti' => 'nullable|numeric',
                    'co_ralenti' => 'nullable|numeric|max:100',
                    'co2_ralenti' => 'nullable|numeric|max:100',
                    'o2_ralenti' => 'nullable|numeric|max:100',
                    'rpm_crucero' => 'nullable|numeric',
                    'hc_crucero' => 'nullable|numeric',
                    'co_crucero' => 'nullable|numeric|max:100',
                    'co2_crucero' => 'nullable|numeric|max:100',
                    'o2_crucero' => 'nullable|numeric|max:100',
                    'presencia_dilucion' => ['nullable', Rule::in(["Si", "No", "si", "no", "SI", "NO"])],
                    'tecnico_mecanica' => ['nullable', Rule::in(["Si", "No", "si", "no", "SI", "NO"])],
                    'causa_rechazo' => [
                        'nullable',
                        function ($attribute, $value, $fail) use (&$request) {
                            // Si el valor es null, se convierte en un arreglo con valor [0]
                            if (is_null($value)) {
                                $request->merge([$attribute => [0]]);
                                $value = [0];
                            }
                            
                            // Verifica si el valor es un número o un arreglo
                            if (!is_array($value) && !is_int($value)) {
                                $fail("El campo $attribute debe ser un número o un arreglo de números.");
                            }
                            
                            // Si es un número, valida que esté entre 0 y 53
                            if (is_int($value) && ($value < 0 || $value > 53)) {
                                $fail("El campo $attribute debe estar entre 0 y 53.");
                            }
                            
                            // Si es un arreglo, valida cada valor dentro del rango
                            if (is_array($value)) {
                                foreach ($value as $item) {
                                    if (!is_int($item) || $item < 0 || $item > 53) {
                                        $fail("Cada valor en el campo $attribute debe estar entre 0 y 53.");
                                    }
                                }
                            }
                        }
                    ],
                    // Valida cada elemento del arreglo si es un arreglo
                    'causa_rechazo.*' => ['integer', 'between:0,53'],
                    'concepto_tecnico_vehiculo' => ['required', Rule::in([1, 2, 3])],
                    'fecha_actualizacion_equipo' => 'date|required',
                    'ciudad' => 'sometimes|numeric',
                    'clase' => ['required', 'numeric'],
                    'combustible' => ['required', 'numeric'],
                    'linea' => 'required|numeric',
                    'marca' => ['required', 'numeric'],
                    'modo_transporte' => ['nullable', 'numeric'],
                    'servicio' => ['nullable', 'numeric'],
                    'tipo_documento' => ['sometimes'],
                    'cda' => ['nullable'],
                    'fecha_tecnico_mecanica' => ['date', 'nullable', new MultipleDateFormats(['Y-m-d', 'Y/m/d'])],
                    'potencia_motor' => ['nullable', 'regex:/^([0-9]+|N\/R|NR)$/'],
                    'fecha_citacion' => ['nullable', 'sometimes', new MultipleDateFormats(['Y-m-d', 'Y/m/d'])],
                    'radicado_forest' => 'nullable',
                    'tipo_operativo' => 'sometimes|numeric',
                    'proveniencia' => ['nullable', Rule::in([211, 212])],
                    'inmovilizacion' => ['nullable', Rule::in([0, 1])],
                    'numero_ejes' => 'nullable|numeric',
                    'capacidad' => ['nullable', 'regex:/^(\d+|N\/R)$/'],
                    'resultado_densidad_preliminar' => 'nullable|numeric',
                    'resultado_densidad_primer_ciclo' => 'nullable|numeric',
                    'resultado_densidad_segundo_ciclo' => 'nullable|numeric',
                    'resultado_densidad_tercer_ciclo' => 'nullable|numeric',
                    'resultado_final_densidad' => 'nullable|numeric',
                    'placa_agente' => 'nullable',
                    'codigo_comparendo' => 'nullable',
                    'id_visita' => 'nullable',
                    'id_sede' => 'nullable|integer',
                ],[
                    // Mensajes personalizados para evitar mensajes genéricos
                    'numeric' => 'El campo :attribute debe ser un número. Valor recibido: :input',
                    'required' => 'El campo :attribute es obligatorio y no fue proporcionado',
                    'integer' => 'El campo :attribute debe ser un número entero. Valor recibido: :input',
                    'date' => 'El campo :attribute debe ser una fecha válida. Valor recibido: :input',
                    'regex' => 'El campo :attribute no cumple con el formato requerido. Valor recibido: :input',
                    'max' => 'El campo :attribute no puede ser mayor a :max. Valor recibido: :input',
                    'in' => 'El campo :attribute debe ser uno de los valores permitidos. Valor recibido: :input',
                    'date_format' => 'El campo :attribute no corresponde con el formato de fecha descrito en la hoja de convenciones :format. Valor recibido: :input',
                    'numero_serie_banco.max' => 'El campo número de serie del banco no puede tener más de 30 caracteres.',
                    'numero_serie_fisico.max' => 'El campo número de serie físico no puede tener más de 30 caracteres.',
                    'numero_serie_electronico.max' => 'El campo número de serie electrónico no puede tener más de 30 caracteres.',
                    'marca_equipo.regex' => 'El campo marca de equipo solo puede contener letras, números, espacios, guiones y rayas al piso.'
                ]);
                if($validator->fails()){
                    foreach ($validator->errors()->toArray() as $campo => $mensajes) {
                        foreach ($mensajes as $mensaje) {
                            // Obtener el valor recibido para el campo
                            $valorRecibido = isset($data[$campo]) ? json_encode($data[$campo]) : 'no proporcionado';
                            
                            // Mejorar mensajes genéricos para que incluyan el nombre del campo y el valor
                            $mensajeMejorado = $mensaje;
                            
                            // Reemplazar :attribute con el nombre del campo
                            $mensajeMejorado = str_replace(':attribute', $campo, $mensajeMejorado);
                            
                            // Reemplazar :input con el valor recibido
                            $mensajeMejorado = str_replace(':input', $valorRecibido, $mensajeMejorado);
                            
                            // Si el mensaje todavía contiene 'validation.', mejorarlo
                            if (str_contains($mensajeMejorado, 'validation.numeric')) {
                                $mensajeMejorado = "El campo '{$campo}' debe ser un número. Valor recibido: {$valorRecibido}";
                            } elseif (str_contains($mensajeMejorado, 'validation.required')) {
                                $mensajeMejorado = "El campo '{$campo}' es obligatorio y no fue proporcionado";
                            } elseif (str_contains($mensajeMejorado, 'validation.')) {
                                // Extraer el tipo de validación y hacer el mensaje más descriptivo
                                $tipoValidacion = str_replace('validation.', '', $mensajeMejorado);
                                $mensajeMejorado = "El campo '{$campo}' no cumple con la validación requerida. Tipo: {$tipoValidacion}. Valor recibido: {$valorRecibido}";
                            }
                            
                            // Si el mensaje no incluye el nombre del campo, agregarlo
                            if (!str_contains($mensajeMejorado, $campo)) {
                                $mensajeMejorado = "El campo '{$campo}': {$mensajeMejorado}";
                            }
                            
                            // Si el mensaje no incluye el valor recibido, agregarlo
                            if (!str_contains($mensajeMejorado, 'Valor recibido') && !str_contains($mensajeMejorado, 'no proporcionado')) {
                                $mensajeMejorado .= ". Valor recibido: {$valorRecibido}";
                            }
                            
                            $aErrores[] = $mensajeMejorado.' Fila['.($sIndiceFila).'] [Campo JSON: \''.$campo.'\']';
                        }
                    }
                }
                // Verificar si 'id_programa' es igual a 60
                if (isset($data['id_programa']) && $data['id_programa'] == 60) {
                    if (isset($data['potencia_motor']) && ($data['potencia_motor'] === 'NR' || $data['potencia_motor'] === 'N/R')) {
                        $data['potencia_motor'] = 0;
                    }
                    if (isset($data['kilometraje']) && ($data['kilometraje'] === 'NR' || $data['kilometraje'] === 'N/R')) {
                        $data['kilometraje'] = 0;
                    }
                }
                if (empty($data['capacidad'])) {
                    $data['capacidad'] = 0;
                } elseif ($data['capacidad'] === 'N/R') {
                    $data['capacidad'] = 0;
                }
                // Si causa_rechazo es un número, lo convierte en un arreglo de un solo elemento
                if (isset($data['causa_rechazo'])) {
                    if (is_array($data['causa_rechazo'])) {
                        // Si es un arreglo, guarda el primer valor en `causa_rechazo` y el arreglo completo en `causa_rechazo_array`
                        $data['causa_rechazo_array'] = $data['causa_rechazo'];
                        $data['causa_rechazo'] = $data['causa_rechazo'][0] ?? null;
                    } else {
                        // Si es un solo valor, conviértelo en arreglo para `causa_rechazo_array`
                        $data['causa_rechazo_array'] = [$data['causa_rechazo']];
                    }
                    $data['causa_rechazo_array'] = json_encode($data['causa_rechazo_array']);
                } else {
                    // Si no existe causa_rechazo, establecer valores por defecto
                    $data['causa_rechazo'] = null;
                    $data['causa_rechazo_array'] = json_encode([]);
                }
                $aErrores = array_merge($aErrores,$this->validarCiclo($data,$sIndiceFila));
                $aErrores = array_merge($aErrores,$this->validarPrograma($data,$sIndiceFila));
                if(count($aErrores)<1){
                    if(isset($data['nit'])){
                      $usuarioExterno = UsuariosExternos::where('numero_documento','=', $data['nit'])->activo()->first();
                      $bUsuarioPrograma = $usuarioExterno->id_programa == $data['id_programa'];
                      $oTransmision->id_usuario_externo = $usuarioExterno ? $usuarioExterno->id : null;
                      $bCda = true;
                      if(!$bUsuarioPrograma){
                        $oTransmision->errores = implode(",",array(trans('app.usarioNoEcontradoModulo',['modulo' => Diccionario::where('id_diccionario','=',$data['id_programa'])->first()->es,'fila' => ($sIndiceFila)])));
                        $oTransmision->b_correcto = false;
                        $oTransmision->ruta_json = $sRutaJson;
                        $oTransmision->save();
                        return response()->json([
                          'name' => 'Error',
                          'state' => 'error',
                          'message' => trans('app.datosNoCargados'),
                          'aErrores' => array(trans('app.usarioNoEcontradoModulo',['modulo' => Diccionario::where('id_diccionario','=',$data['id_programa'])->first()->es,'fila' => ($sIndiceFila)]))
                        ]);
                      }
                      $data['tipo_operativo']  = 204;
                    }

                    $clase = Clase::where('codigo_clase','=', $data['clase'])->where('id_estado','=',1)->first();
                    $combustible = TipoCombustible::where('codigo_tipo_combustible','=', $data['combustible'])->where('id_estado','=',1)->first();
                    $marca = Marca::where('codigo_marca','=', $data['marca'])->where('id_estado','=',1)->first();
                    // Buscar línea solo si existe la marca para evitar errores al acceder a id
                    $linea = null;
                    if($marca){
                        $linea = $this->buscarLineaVehiculo($data['linea'], $marca, $bWebService, $data['id_programa']);
                    }
                    if(isset($data['modo_transporte']) && !is_null($data['modo_transporte'])){
                        $modoTransporte = ModoTransporte::where('codigo_modo_transporte','=', $data['modo_transporte'])->where('id_estado','=',1)->first();
                        $data['modo_transporte']  = $modoTransporte->id;
                    }
                    if(isset($data['servicio'])){
                        $servicio = TipoServicio::where('codigo_tipo_servicio','=', $data['servicio'])->where('id_estado','=',1)->first();
                    }
                    
                    if(isset($data['tipo_documento'])){
                        try {
                            // Verificar si la tabla existe en data_storage
                            $schema = config('database.connections.data_storage.search_path', env('DATA_STORAGE_DB_PREFIX', 'public'));
                            $connection = \Illuminate\Support\Facades\DB::connection('data_storage');
                            $connection->statement("SET search_path TO {$schema}, public");
                            
                            $tablaExiste = $connection->select(
                                "SELECT EXISTS (SELECT FROM information_schema.tables WHERE table_schema = ? AND table_name = 'tipo_documento')",
                                [$schema]
                            );
                            
                            if ($tablaExiste[0]->exists ?? false) {
                                $tipoDocumento = TipoDocumento::where('codigo','=', $data['tipo_documento'])->first();
                                if ($tipoDocumento) {
                                    $data['tipo_documento'] = $tipoDocumento->id;
                                } else {
                                    $aErrores[] = 'El tipo de documento ingresado no corresponde con ninguno de los tipos de documento establecidos. Error en '.' Fila['.($sIndiceFila).'] [Campo JSON: \'tipo_documento\']';
                                }
                            } else {
                                // Si la tabla no existe en data_storage, intentar buscar en sda_conf
                                try {
                                    $tipoDocumento = \Illuminate\Support\Facades\DB::connection('pgsql')
                                        ->table('sda_conf.tipo_documento')
                                        ->where('codigo', '=', $data['tipo_documento'])
                                        ->first();
                                    if ($tipoDocumento) {
                                        // Si encontramos el tipo de documento, usar su ID
                                        // Nota: Esto asume que el ID es compatible entre schemas
                                        $data['tipo_documento'] = $tipoDocumento->id;
                                    } else {
                                        $aErrores[] = 'El tipo de documento ingresado no corresponde con ninguno de los tipos de documento establecidos. Error en '.' Fila['.($sIndiceFila).'] [Campo JSON: \'tipo_documento\']';
                                    }
                                } catch (\Exception $e) {
                                    Log::warning('Error al validar tipo_documento desde sda_conf: ' . $e->getMessage());
                                    $aErrores[] = 'Error al validar el tipo de documento. Error en '.' Fila['.($sIndiceFila).'] [Campo JSON: \'tipo_documento\']';
                                }
                            }
                        } catch (\Exception $e) {
                            Log::error('Error al validar tipo_documento: ' . $e->getMessage(), [
                                'tipo_documento' => $data['tipo_documento'],
                                'fila' => $sIndiceFila,
                            ]);
                            $aErrores[] = 'Error al validar el tipo de documento. Error en '.' Fila['.($sIndiceFila).'] [Campo JSON: \'tipo_documento\']';
                        }
                    }
                    $data['id_usuario_externo'] = isset($usuarioExterno) ? $usuarioExterno->id : null;
                    if(!$combustible){
                        $aErrores[] = 'El combustible ingresado no corresponde con ninguno de los combustibles establecidos. Error en '.' Fila['.($sIndiceFila).'] [Campo JSON: \'combustible\']';
                    }else{
                        $data['combustible']  = $combustible->id;
                    }
                    if(!$clase){
                        $aErrores[] = 'La Clase de vehículo ingresada no corresponde con ninguna de las clases de vehiculos establecidas. Error en '.' Fila['.($sIndiceFila).'] [Campo JSON: \'clase\']';
                    }else{
                        $data['clase']  = $clase->id;
                    }
                    if(!$linea && $marca){
                        // Primera validación falló, intentar múltiples estrategias
                        // 1. Intentar con codigo_web_service filtrando por marca
                        $lineaAlternativa = Linea::where('codigo_web_service', '=', $data['linea'])
                            ->where('id_estado', '=', 1)
                            ->where('id_marca', '=', $marca->id)
                            ->first();
                        
                        // 2. Si no se encuentra, intentar con codigo_linea sin filtrar por marca
                        if(!$lineaAlternativa){
                            $lineaAlternativa = Linea::where('codigo_linea', '=', $data['linea'])
                                ->where('id_estado', '=', 1)
                                ->first();
                            
                            // Verificar que pertenezca a la marca
                            if($lineaAlternativa && $lineaAlternativa->id_marca != $marca->id){
                                $lineaAlternativa = null; // No pertenece a la marca
                            }
                        }
                        
                        // 3. Si no se encuentra, intentar con codigo_web_service sin filtrar por marca
                        if(!$lineaAlternativa){
                            $lineaAlternativa = Linea::where('codigo_web_service', '=', $data['linea'])
                                ->where('id_estado', '=', 1)
                                ->first();
                            
                            // Verificar que pertenezca a la marca
                            if($lineaAlternativa && $lineaAlternativa->id_marca != $marca->id){
                                $lineaAlternativa = null; // No pertenece a la marca
                            }
                        }
                        
                        if(!$lineaAlternativa){
                            $aErrores[] = 'La linea ingresada no corresponde con ninguna de las lineas de vehiculos establecidas para la marca indicada. Error en '.' Fila['.($sIndiceFila).'] [Campo JSON: \'linea\']';
                            // Log detallado cuando no se encuentra la línea
                            \Log::warning("Línea no encontrada después de múltiples intentos", [
                                'codigo_linea' => $data['linea'],
                                'id_marca' => $marca->id,
                                'codigo_marca' => $marca->codigo_marca ?? 'N/A',
                                'fila' => $sIndiceFila,
                                'intentos' => [
                                    'codigo_linea_con_marca' => 'intentado',
                                    'codigo_web_service_con_marca' => 'intentado',
                                    'codigo_linea_sin_marca' => 'intentado',
                                    'codigo_web_service_sin_marca' => 'intentado'
                                ]
                            ]);
                        }else{
                            $linea = $lineaAlternativa;
                            // Validar pertenencia de línea a la marca
                            if($linea->id_marca != $marca->id){
                                $aErrores[] = 'La línea indicada no pertenece a la marca enviada. Error en '.' Fila['.($sIndiceFila).'] [Campos JSON: \'marca\', \'linea\']';
                            }else{
                                // Actualizar el campo linea con el codigo_linea para que se guarde correctamente en la base
                                $data['linea'] = $linea->codigo_linea;
                            }
                        }
                    }elseif($linea && $marca){
                        // Si se encontró por el método principal, verificar pertenencia y usar el codigo_linea
                        if($linea->id_marca != $marca->id){
                            $aErrores[] = 'La línea indicada no pertenece a la marca enviada. Error en '.' Fila['.($sIndiceFila).'] [Campos JSON: \'marca\', \'linea\']';
                        }else{
                            $data['linea'] = $linea->codigo_linea;
                            // Sin log cuando encuentra la línea - solo se registra cuando hay problemas
                        }
                    }
                    if(!$marca){
                        $aErrores[] = 'La marca ingresada no corresponde con ninguna de las marcas de vehiculos establecidas. Error en '.' Fila['.($sIndiceFila).'] [Campo JSON: \'marca\']';
                    }else{
                        $data['marca']  = $marca->id;
                    }
                    
                    $data['ciudad'] = isset($data['ciudad']) ? $data['ciudad'] : 11001000;
                    $data['inmovilizacion'] = isset($data['inmovilizacion']) ? ( $data['inmovilizacion'] == 1 ? true : false ): null;
                    if(isset($data['servicio'])){
                        if(!$servicio){
                            $aErrores[] = 'El tipo de servicio de vehiculo ingresado no corresponde con ninguna de las tipos de servicio establecidos. Error en '.' Fila['.($sIndiceFila).'] [Campo JSON: \'servicio\']';
                        }else{
                            $data['servicio']  = $servicio->id;
                        }
                    }


                    $data['id_estado']  = 1;

                    if ($data['id_programa'] === 59 && $bWebService){
                        $data['proveniencia'] = 211;
                    }

                    foreach($data as $llave=>$item){
                        if(in_array($item,array("Si","No","si","no","SI","NO"))){

                            $data[$llave] = strtoupper($item) == "SI" ? true : false;
                        }
                    }
                    // Validación de placas según tipo de ciclo
                    if(isset($data['placa'])){
                        $re_tradicional = '/(^[a-zA-Z]{3}[0-9]{3}$)/um'; // ABC123
                        $re_moto1 = '/(^[a-zA-Z]{3}[0-9]{2}$)/um'; // ABC12
                        $re_moto2 = '/(^[a-zA-Z]{3}[0-9]{2}[a-zA-Z0-9]{0,1}$)/um'; // ABC12D
                        $re_moto3 = '/(^[0-9]{3}[a-zA-Z]{3}$)/um'; // 123ABC
                        
                        $es_valida = false;
                        
                        // Si es moto (tipo_ciclo = 3), aceptar tres formatos: ABC12, ABC12D, 123ABC
                        if(isset($data['tipo_ciclo']) && $data['tipo_ciclo'] == 3){
                            $es_valida = preg_match($re_moto1, $data['placa']) || 
                                        preg_match($re_moto2, $data['placa']) || 
                                        preg_match($re_moto3, $data['placa']);
                        } elseif (isset($data['tipo_ciclo']) && $data['tipo_ciclo'] == 1) {
                            // Diesel (tipo_ciclo = 1): permitir ABC123 y 123ABC
                            $es_valida = preg_match($re_tradicional, $data['placa']) ||
                                        preg_match($re_moto3, $data['placa']);
                        } else {
                            // Otto u otros: solo formato tradicional ABC123
                            $es_valida = preg_match($re_tradicional, $data['placa']);
                        }
                        
                        if(!$es_valida){
                            $aErrores[] = trans('app.placaIncorrecta',[ "fila" => ($sIndiceFila)]) . " [Campo JSON: 'placa']";
                        }
                    }
                    if(isset($data['cda'])){
                        $oCda = ListaCda::where('codigo','=',$data['cda'])->first();
                        $data['cda'] = $oCda->id;
                        // Procesar el teléfono del CDA
                        if(isset($data['telefono_cda'])) {
                            // Si viene directamente el campo telefono_cda, usarlo
                            $data['telefono_cda'] = $data['telefono_cda'];
                        } elseif(isset($data['telefono']) && $oCda) {
                            // Si viene el campo telefono y hay CDA, copiarlo a telefono_cda
                            $data['telefono_cda'] = $data['telefono'];
                            unset($data['telefono']); // Remover el campo telefono para evitar conflictos
                        }
                    }
                    // VALORES BOLEANOS
                    if (isset($data['tecnico_mecanica'])) {
                        $data['tecnico_mecanica'] = $data['tecnico_mecanica'] == 'SI' ? true : false;
                    }
                    if (isset($data['fugas_tubo_escape'])) {
                        $data['fugas_tubo_escape'] = $data['fugas_tubo_escape'] == 'SI' ? true : false;
                    }
                    if (isset($data['fugas_silenciador'])) {
                        $data['fugas_silenciador'] = $data['fugas_silenciador'] == 'SI' ? true : false;
                    }
                    if (isset($data['accesorios_deformaciones_obstrucciones_tubo_escape'])) {
                        $data['accesorios_deformaciones_obstrucciones_tubo_escape'] = $data['accesorios_deformaciones_obstrucciones_tubo_escape'] == 'SI' ? true : false;
                    }
                    if (isset($data['ausencia_tapa_combustible_fugas'])) {
                        $data['ausencia_tapa_combustible_fugas'] = $data['ausencia_tapa_combustible_fugas'] == 'SI' ? true : false;
                    }
                    if (isset($data['ausencia_mal_estado_filtro_aire'])) {
                        $data['ausencia_mal_estado_filtro_aire'] = $data['ausencia_mal_estado_filtro_aire'] == 'SI' ? true : false;
                    }
                    if (isset($data['ausencia_tapa_aceite_fugas_aceite'])) {
                        $data['ausencia_tapa_aceite_fugas_aceite'] = $data['ausencia_tapa_aceite_fugas_aceite'] == 'SI' ? true : false;
                    }
                    if (isset($data['salidas_adicionales_diseno'])) {
                        $data['salidas_adicionales_diseno'] = $data['salidas_adicionales_diseno'] == 'SI' ? true : false;
                    }
                    if (isset($data['pcv'])) {
                        $data['pcv'] = $data['pcv'] == 'SI' ? true : false;
                    }
                    if (isset($data['presencia_humo_negro_azul'])) {
                        $data['presencia_humo_negro_azul'] = $data['presencia_humo_negro_azul'] == 'SI' ? true : false;
                    }
                    if (isset($data['dispositivos_alteran_rpm'])) {
                        $data['dispositivos_alteran_rpm'] = $data['dispositivos_alteran_rpm'] == 'SI' ? true : false;
                    }
                    if (isset($data['revoluciones_inestables'])) {
                        $data['revoluciones_inestables'] = $data['revoluciones_inestables'] == 'SI' ? true : false;
                    }
                    if (isset($data['falla_sistema_refrigeracion'])) {
                        $data['falla_sistema_refrigeracion'] = $data['falla_sistema_refrigeracion'] == 'SI' ? true : false;
                    }
                    if (isset($data['indicacion_mal_funcionamiento_motor'])) {
                        $data['indicacion_mal_funcionamiento_motor'] = $data['indicacion_mal_funcionamiento_motor'] == 'SI' ? true : false;
                    }
                    if (isset($data['sistema_control_velocidad_motor'])) {
                        $data['sistema_control_velocidad_motor'] = $data['sistema_control_velocidad_motor'] == 'SI' ? true : false;
                    }
                    if (isset($data['falla_temperatura_motor'])) {
                        $data['falla_temperatura_motor'] = $data['falla_temperatura_motor'] == 'SI' ? true : false;
                    }
                    if (isset($data['inestabilidad_durante_ciclos_medicion'])) {
                        $data['inestabilidad_durante_ciclos_medicion'] = $data['inestabilidad_durante_ciclos_medicion'] == 'SI' ? true : false;
                    }
                    if (isset($data['diferencias_aritmeticas'])) {
                        $data['diferencias_aritmeticas'] = $data['diferencias_aritmeticas'] == 'SI' ? true : false;
                    }
                    if (isset($data['generadores_ruido'])) {
                        $data['generadores_ruido'] = $data['generadores_ruido'] == 'SI' ? true : false;
                    }
                    if (isset($data['velocidad_no_alcanzada_5_seg'])) {
                        $data['velocidad_no_alcanzada_5_seg'] = $data['velocidad_no_alcanzada_5_seg'] == 'SI' ? true : false;
                    }
                    if (isset($data['falla_subita_motor'])) {
                        $data['falla_subita_motor'] = $data['falla_subita_motor'] == 'SI' ? true : false;
                    }
                    if (isset($data['presencia_dilucion'])) {
                        $data['presencia_dilucion'] = $data['presencia_dilucion'] == 'SI' ? true : false;
                    }
                    if (isset($data['inmovilizacion'])) {
                        $data['inmovilizacion'] = $data['inmovilizacion'] == 'SI' ? true : false;
                    }
                    if (isset($data['b_herramienta'])) {
                        $data['b_herramienta'] = $data['b_herramienta'] == 'SI' ? true : false;
                    }
                    
                    // Si el client_id es 5 (BlueSky), marcar b_herramienta como true
                    if ($clientId == 5) {
                        $data['b_herramienta'] = true;
                    }
                    
                    if (isset($data['modificaciones_motor'])) {
                        $data['modificaciones_motor'] = $data['modificaciones_motor'] == 'SI' ? true : false;
                    }
                    if (isset($data['b_carga'])) {
                        $data['b_carga'] = $data['b_carga'] == 'SI' ? true : false;
                    }
                    if (isset($data['b_prueba_revisada_alerta'])) {
                        $data['b_prueba_revisada_alerta'] = $data['b_prueba_revisada_alerta'] == 'SI' ? true : false;
                    }
                    if (isset($data['bConvertidorCatalitico'])) {
                        $data['bConvertidorCatalitico'] = $data['bConvertidorCatalitico'] == 'SI' ? true : false;
                    }
                    if (isset($data['potencia_motor']) && ($data['potencia_motor'] === 'NR' || $data['potencia_motor'] === 'N/R')) {
                        $data['potencia_motor'] = null; // O puedes usar 0 u otro valor por defecto
                    }
                    
                    // if (isset($data['presencia_dilucion'])) {
                    //     $data['presencia_dilucion'] = in_array(strtolower($data['presencia_dilucion']), ['si', 'sí']);
                    // }
                    // Normalizar formato de fecha_resolucion a Y-m-d si viene en otro formato
                    if (isset($data['fecha_resolucion']) && !empty($data['fecha_resolucion'])) {
                        $data['fecha_resolucion'] = $this->normalizarFechaSimple($data['fecha_resolucion']);
                    }

                    $aInsert[] = $data;

                }





            }catch (Exception $e){
                // Error de procesamiento ya se guarda en BD, no registrar en log
                
                return response()->json([
                    'name' => 'Error',
                    'state' => 'error',
                    'message' => 'Error en el procesamiento de los datos en la fila ' . $sIndiceFila . ': ' . $e->getMessage(),
                    'aErrores' => ['Error en fila ' . $sIndiceFila . ': ' . $e->getMessage()]
                ]);
            }

        }

        if(count($aErrores)> 0){
            if(isset($data['nit'])){
                if(!isset($oTransmision->id_usuario_externo)){
                    $usuarioExterno = UsuariosExternos::where('numero_documento','=', $data['nit'])->activo()->first();
                    $oTransmision->id_usuario_externo = $usuarioExterno ? $usuarioExterno->id : null;
                }
                $oTransmision->errores = implode(",",$aErrores);
                $oTransmision->b_correcto = false;
                $oTransmision->ruta_json = $sRutaJson;
                $oTransmision->save();
            }
            return response()->json([
                'name' => trans('app.alerta'),
                'state' => 'warning',
                'message' => trans('app.datosNoCargados'),
                'aErrores' => $aErrores
            ]);
        }
        $aRepetidos = array();
        $aInsertar = array(); // Array para batch insert
        
        foreach($aInsert as $key=>$insert){
            $bExiste = null;
            // Convertir "Si" a true y "No" a false 
            // if (isset($insert['presencia_dilucion'])) {
            //     $insert['presencia_dilucion'] = in_array(strtolower($insert['presencia_dilucion']), ['si', 'sí']);
            // }
            if(!$bWebService){
                // Validación de duplicados: debe coincidir EXACTAMENTE con los mismos criterios del controlador
                // OPTIMIZADO: usar exists() en lugar de first() para mejor rendimiento
                $bExiste = Vehiculo::where('id_estado','=',1)
                ->where('fecha_hora_inicio_prueba','=',$insert['fecha_hora_inicio_prueba'] ?? null)
                ->where('placa','=',$insert['placa'] ?? null)
                ->where('numero_serie_fisico','=',$insert['numero_serie_fisico'] ?? null)
                ->where('numero_consecutivo_prueba','=',$insert['numero_consecutivo_prueba'] ?? null)
                ->exists(); // exists() es más rápido que first() porque solo verifica existencia
            }
            if($bExiste){
                $aRepetidos[]= $key+1;
            }else{
                // Agregar a la lista para batch insert
                $aInsertar[] = $insert;
            }
        }
        
        // Batch insert para mejorar rendimiento con múltiples vehículos
        $vehiculosGuardados = 0;
        $vehiculosConError = 0;
        
        if(count($aInsertar) > 0){
            try{
                // Log removido para mejor rendimiento (solo en debug)
                if (config('app.debug')) {
                    Log::debug('Iniciando guardado de vehículos', ['total' => count($aInsertar)]);
                }
                
                // Procesar en chunks para evitar problemas de memoria con grandes volúmenes
                $chunks = array_chunk($aInsertar, 100); // Procesar 100 a la vez
                
                // Asegurar que se use la conexión y schema correctos antes de crear vehículos
                $schema = config('database.connections.data_storage.search_path', env('DATA_STORAGE_DB_PREFIX', 'public'));
                $connection = \Illuminate\Support\Facades\DB::connection('data_storage');
                $connection->statement("SET search_path TO {$schema}, public");
                
                foreach($chunks as $chunkIndex => $chunk){
                    foreach($chunk as $insert){
                        try{
                            // Asegurar que el modelo use la conexión correcta
                            $oVehiculo = Vehiculo::on('data_storage')->create($insert);
                            $vehiculosGuardados++;
                        
                            if(isset($insert['id_usuario'])){
                                Log::logCrear($insert['id_usuario'], 'conf_vehiculos', $oVehiculo->id, ['placa' => $oVehiculo->placa,'numero_serie' => $oVehiculo->numero_vin_serie],'crear_'.$insert['id_programa']);
                            }
                        } catch (\Exception $exception) {
                            $vehiculosConError++;
                            // Solo log en debug para no afectar rendimiento
                            if (config('app.debug')) {
                                Log::error('Error al crear vehículo: ' . $exception->getMessage(), [
                                    'placa' => $insert['placa'] ?? 'No disponible',
                                    'numero_serie_fisico' => $insert['numero_serie_fisico'] ?? 'No disponible',
                                ]);
                            }
                        }
                    }
                }
                
                // Log removido para mejor rendimiento (solo en debug si hay errores)
                if (config('app.debug') && $vehiculosConError > 0) {
                    Log::warning('Algunos vehículos no se guardaron', [
                        'guardados' => $vehiculosGuardados,
                        'errores' => $vehiculosConError
                    ]);
                }
            } catch (\Exception $exception) {
                // Solo registrar errores críticos del sistema en modo debug
                if (config('app.debug')) {
                    Log::error('Error crítico en batch insert de vehículos: ' . $exception->getMessage(), [
                        'total_vehiculos' => count($aInsertar),
                        'trace' => $exception->getTraceAsString()
                    ]);
                }
            
                // Devolver una respuesta más específica al cliente
                return response()->json([
                    'name' => 'Error',
                    'state' => 'error',
                    'message' => 'Error al procesar los vehículos: ' . $exception->getMessage(),
                    'aErrores' => ['Error al crear vehículos: ' . $exception->getMessage()]
                ], 500); // Código de estado 500 para error del servidor
            }
        }
        if($bCda){
            $oTransmision->errores = null;
            $oTransmision->b_correcto = true;
            $oTransmision->ruta_json = $sRutaJson;
            $oTransmision->save();
        }

        // Preparar respuesta con información sobre vehículos guardados
        $responseData = [
            'name' => trans('app.correcto'),
            'state' => 'success',
            'message' => trans('app.transaccionRealizada'),
            'aRepetidos' => $aRepetidos,
        ];
        
        // Agregar información sobre vehículos guardados si está disponible
        if (isset($vehiculosGuardados)) {
            $responseData['vehiculos_guardados'] = $vehiculosGuardados;
        }
        if (isset($vehiculosConError)) {
            $responseData['vehiculos_con_error'] = $vehiculosConError;
        }
        
        return response()->json($responseData);
    }

    function convertCsvToArray($file, $delimiter) {
        if (($handle = fopen($file, 'r')) !== FALSE) {
          $i = 0;
          while (($lineArray = fgetcsv($handle, 4000, $delimiter, '"')) !== FALSE) {
            for ($j = 0; $j < count($lineArray); $j++) {
              $arr[$i][$j] = $lineArray[$j];
            }
            $i++;
          }
          fclose($handle);
        }
        return $arr;
    }
    public function labelsPlantillaCda(){
        $labels = array(
            "tipo_ciclo",
            "dia_semana",
            "nit",
            "numero_revision_tecnico_mecanica",
            "controlador",
            "inspector_realiza_prueba",
            "numero_resolucion",
            "fecha_resolucion",
            "vr_pef_ltoe",
            "numero_serie_banco",
            "numero_serie_fisico",
            "numero_serie_electronico",
            "marca_equipo",
            "valor_span_bajo_hc",
            "resultado_de_vr_span_bajo_hc",
            "valor_span_bajo_co",
            "resultado_de_vr_span_bajo_co",
            "valor_span_bajo_co2",
            "resultado_de_vr_span_bajo_co2",
            "valor_span_alto_hc",
            "resultado_de_vr_span_alto_hc",
            "valor_span_alto_co",
            "resultado_de_vr_span_alto_co",
            "valor_span_alto_co2",
            "resultado_de_vr_span_alto_co2",
            "valor_primer_punto_linealidad",
            "resultado_primer_punto_linealidad",
            "valor_segundo_punto_linealidad",
            "resultado_segundo_punto_linealidad",
            "valor_tercer_punto_linealidad",
            "resultado_tercer_punto_linealidad",
            "valor_cuarto_punto_linealidad",
            "resultado_cuarto_punto_linealidad",
            "fecha_hora_ultima_verificacion_ajuste",
            "nombre_software",
            "version_software",
            "numero_consecutivo_prueba",
            "fecha_hora_inicio_prueba",
            "fecha_hora_final_prueba",
            "fecha_hora_aborto_prueba",
            "metodo_medicion_temperatura_motor",
            "temperatura_ambiente",
            "humedad_relativa",
            "causal_aborto_analisis",
            "nombre_razon_social_propietario",
            "tipo_documento",
            "numero_documento",
            "direccion",
            "telefono",
            "telefono_cda",
            "ciudad",
            "nombre_empresa",
            "marca",
            "linea",
            "ano_modelo",
            "placa",
            "cilindraje",
            "diseno",
            "tipo_motor",
            "clase",
            "servicio",
            "modo_transporte",
            "combustible",
            "numero_ejes",
            "capacidad",
            "b_carga",
            "numero_motor",
            "numero_vin_serie",
            "numero_licencia_transito",
            "kilometraje",
            "potencia_motor",
            "fugas_tubo_escape",
            "fugas_silenciador",
            "accesorios_deformaciones_obstrucciones_tubo_escape",
            "ausencia_tapa_combustible_fugas",
            "ausencia_mal_estado_filtro_aire",
            "ausencia_tapa_aceite_fugas_aceite",
            "salidas_adicionales_diseno",
            "pcv",
            "presencia_humo_negro_azul",
            "dispositivos_alteran_rpm",
            "revoluciones_inestables",
            "falla_sistema_refrigeracion",
            "indicacion_mal_funcionamiento_motor",
            "sistema_control_velocidad_motor",
            "falla_temperatura_motor",
            "inestabilidad_durante_ciclos_medicion",
            "diferencias_aritmeticas",
            "generadores_ruido",
            "temperatura_inicial_motor",
            "temperatura_motor",
            "temperatura_final_motor",
            "velocidad_no_alcanzada_5_seg",
            "rpm_velocidad_gobernada",
            "falla_subita_motor",
            "rpm_ralenti",
            "rpm_ralenti_ciclo0",
            "resultado_ciclo_preliminar",
            "resultado_densidad_preliminar",
            "rpm_gobernada_ciclo_preliminar",
            "resultado_opacidad_primer_ciclo",
            "resultado_densidad_primer_ciclo",
            "rpm_gobernada_primer_ciclo",
            "resultado_opacidad_segundo_ciclo",
            "resultado_densidad_segundo_ciclo",
            "rpm_gobernada_segundo_ciclo",
            "resultado_opacidad_tercer_ciclo",
            "resultado_densidad_tercer_ciclo",
            "rpm_gobernada_tercer_ciclo",
            "resultado_final",
            "resultado_final_densidad",
            "hc_ralenti",
            "co_ralenti",
            "co2_ralenti",
            "o2_ralenti",
            "rpm_crucero",
            "hc_crucero",
            "co_crucero",
            "co2_crucero",
            "o2_crucero",
            "presencia_dilucion",
            "causa_rechazo",
            "concepto_tecnico_vehiculo",
            "fecha_actualizacion_equipo",
        );
        return $labels;
    }

    /**
     * Función auxiliar para validar campos de manera segura
     * Verifica si existe la llave y si es null, evitando errores "Undefined index"
     * 
     * @param array $data Array de datos a validar
     * @param string $campo Nombre del campo a validar
     * @param string $mensajeError Mensaje de error a retornar si falla la validación
     * @param int $key Número de fila para el mensaje de error
     * @param bool $condicionAdicional Condición adicional para determinar si se debe validar
     * @return string|null Mensaje de error si falla la validación, null si es válido
     */
    private function validarCampo($data, $campo, $mensajeError, $key, $condicionAdicional = true) {
        // Si no se debe validar por condición adicional, retornamos null
        if (!$condicionAdicional) {
            return null;
        }
        
        // Si no existe la llave, consideramos que falta el campo requerido
        if (!isset($data[$campo])) {
            return $mensajeError . " [Campo JSON: '" . $campo . "']";
        }
        
        // Si existe la llave, verificamos si es null o vacía
        if (is_null($data[$campo])) {
            return $mensajeError . " [Campo JSON: '" . $campo . "']";
        }
        
        return null;
    }

    public function validarCiclo($data,$key){

        $tipo_ciclo = $data['tipo_ciclo'];

        $aErrores = array();

        switch ($tipo_ciclo) {
            case 3:
                $error = $this->validarCampo($data, 'valor_span_bajo_hc', trans('app.valorSpanBajoHcRequeridoCiclo',[ "fila" => $key]), $key);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'resultado_de_vr_span_bajo_hc', trans('app.resultadoSpanBajoHcRequeridoCiclo',[ "fila" => $key]), $key);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'valor_span_bajo_co', trans('app.valorSpanBajoCoRequeridoCiclo',[ "fila" => $key]), $key);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'resultado_de_vr_span_bajo_co', trans('app.resultadoSpanBajoCoRequeridoCiclo',[ "fila" => $key]), $key);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'valor_span_bajo_co2', trans('app.valorSpanBajoCo2RequeridoCiclo',[ "fila" => $key]), $key);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'resultado_de_vr_span_bajo_co2', trans('app.resultadoSpanBajoCo2RequeridoCiclo',[ "fila" => $key]), $key);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'valor_span_alto_hc', trans('app.valorSpanAltoHcRequeridoCiclo',[ "fila" => $key]), $key);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'resultado_de_vr_span_alto_hc', trans('app.resultadoSpanAltoHcRequeridoCiclo',[ "fila" => $key]), $key);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'valor_span_alto_co', trans('app.valorSpanAltoCoRequeridoCiclo',[ "fila" => $key]), $key);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'resultado_de_vr_span_alto_co', trans('app.resultadoSpanAltoCoRequeridoCiclo',[ "fila" => $key]), $key);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'valor_span_alto_co2', trans('app.valorSpanAltoCo2RequeridoCiclo',[ "fila" => $key]), $key);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'resultado_de_vr_span_alto_co2', trans('app.resultadoSpanAltoCo2RequeridoCiclo',[ "fila" => $key]), $key);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'salidas_adicionales_diseno', trans('app.salidasAdicionalesRequeridoCiclo',[ "fila" => $key]), $key);
                if ($error) $aErrores[] = $error;
                
                //if(is_null($data['presencia_humo_negro_azul'])){ $aErrores[] = trans('app.presenciaHumoNegroAzulRequeridoCiclo',[ "fila" => $key]); }
                
                // Validaciones condicionales basadas en concepto_tecnico_vehiculo
                $esAprobado = isset($data['concepto_tecnico_vehiculo']) && $data['concepto_tecnico_vehiculo'] == 1;
                
                $error = $this->validarCampo($data, 'hc_ralenti', trans('app.hcRalentiRequeridoCiclo',[ "fila" => $key]), $key, $esAprobado);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'co_ralenti', trans('app.coRalentiRequeridoCiclo',[ "fila" => $key]), $key, $esAprobado);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'co2_ralenti', trans('app.co2RalentiRequeridoCiclo',[ "fila" => $key]), $key, $esAprobado);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'o2_ralenti', trans('app.o2RalentiRequeridoCiclo',[ "fila" => $key]), $key, $esAprobado);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'tipo_motor', trans('app.tipoMotorRequeridoCiclo',[ "fila" => $key]), $key);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'diseno', trans('app.disenoRequeridoCiclo',[ "fila" => $key]), $key);
                if ($error) $aErrores[] = $error;
                
                //if(is_null($data['temperatura_inicial_motor']) && $data['concepto_tecnico_vehiculo'] == 1){ $aErrores[] = trans('app.temperaturaMotorRequeridoCiclo',[ "fila" => $key]); }
                break;
            case 2:
                $error = $this->validarCampo($data, 'valor_span_bajo_hc', trans('app.valorSpanBajoHcRequeridoCiclo',[ "fila" => $key]), $key);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'resultado_de_vr_span_bajo_hc', trans('app.resultadoSpanBajoHcRequeridoCiclo',[ "fila" => $key]), $key);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'valor_span_bajo_co', trans('app.valorSpanBajoCoRequeridoCiclo',[ "fila" => $key]), $key);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'resultado_de_vr_span_bajo_co', trans('app.resultadoSpanBajoCoRequeridoCiclo',[ "fila" => $key]), $key);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'valor_span_bajo_co2', trans('app.valorSpanBajoCo2RequeridoCiclo',[ "fila" => $key]), $key);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'resultado_de_vr_span_bajo_co2', trans('app.resultadoSpanBajoCo2RequeridoCiclo',[ "fila" => $key]), $key);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'valor_span_alto_hc', trans('app.valorSpanAltoHcRequeridoCiclo',[ "fila" => $key]), $key);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'resultado_de_vr_span_alto_hc', trans('app.resultadoSpanAltoHcRequeridoCiclo',[ "fila" => $key]), $key);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'valor_span_alto_co', trans('app.valorSpanAltoCoRequeridoCiclo',[ "fila" => $key]), $key);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'resultado_de_vr_span_alto_co', trans('app.resultadoSpanAltoCoRequeridoCiclo',[ "fila" => $key]), $key);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'valor_span_alto_co2', trans('app.valorSpanAltoCo2RequeridoCiclo',[ "fila" => $key]), $key);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'resultado_de_vr_span_alto_co2', trans('app.resultadoSpanAltoCo2RequeridoCiclo',[ "fila" => $key]), $key);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'salidas_adicionales_diseno', trans('app.salidasAdicionalesRequeridoCiclo',[ "fila" => $key]), $key);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'pcv', trans('app.pcvRequeridoCiclo',[ "fila" => $key]), $key);
                if ($error) $aErrores[] = $error;
                
                //if(is_null($data['presencia_humo_negro_azul'])){ $aErrores[] = trans('app.presenciaHumoNegroAzulRequeridoCiclo',[ "fila" => $key]); }
                
                // Validaciones condicionales basadas en concepto_tecnico_vehiculo
                $esAprobado = isset($data['concepto_tecnico_vehiculo']) && $data['concepto_tecnico_vehiculo'] == 1;
                
                $error = $this->validarCampo($data, 'hc_ralenti', trans('app.hcRalentiRequeridoCiclo',[ "fila" => $key]), $key, $esAprobado);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'co_ralenti', trans('app.coRalentiRequeridoCiclo',[ "fila" => $key]), $key, $esAprobado);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'co2_ralenti', trans('app.co2RalentiRequeridoCiclo',[ "fila" => $key]), $key, $esAprobado);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'o2_ralenti', trans('app.o2RalentiRequeridoCiclo',[ "fila" => $key]), $key, $esAprobado);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'rpm_crucero', trans('app.rpmCruceroRequeridoCiclo',[ "fila" => $key]), $key, $esAprobado);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'hc_crucero', trans('app.hcCruceroRequeridoCiclo',[ "fila" => $key]), $key, $esAprobado);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'co_crucero', trans('app.coCruceroRequeridoCiclo',[ "fila" => $key]), $key, $esAprobado);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'co2_crucero', trans('app.co2CruceroRequeridoCiclo',[ "fila" => $key]), $key, $esAprobado);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'o2_crucero', trans('app.o2CruceroRequeridoCiclo',[ "fila" => $key]), $key, $esAprobado);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'presencia_dilucion', trans('app.presenciaDilucionRequeridoCiclo',[ "fila" => $key]), $key);
                if ($error) $aErrores[] = $error;
                
                //if(is_null($data['tipo_motor'])){ $aErrores[] = trans('app.tipoMotorRequeridoCiclo',[ "fila" => $key]); }
                
                $error = $this->validarCampo($data, 'falla_sistema_refrigeracion', trans('app.fallaSistemaRefrigeracionRequeridoCiclo',[ "fila" => $key]), $key);
                if ($error) $aErrores[] = $error;
                
                //if(is_null($data['temperatura_inicial_motor']) && $data['concepto_tecnico_vehiculo'] == 1){ $aErrores[] = trans('app.temperaturaMotorRequeridoCiclo',[ "fila" => $key]); }

                break;
            case 1:
                $error = $this->validarCampo($data, 'valor_primer_punto_linealidad', trans('app.valorPrimerPuntoLinealidadRequeridoCiclo',[ "fila" => $key]), $key);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'resultado_primer_punto_linealidad', trans('app.resultadoPrimerPuntoLinealidadRequeridoCiclo',[ "fila" => $key]), $key);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'valor_segundo_punto_linealidad', trans('app.valorSegundoPuntoLinealidadRequeridoCiclo',[ "fila" => $key]), $key);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'resultado_segundo_punto_linealidad', trans('app.resultadoSegundoPuntoLinealidadRequeridoCiclo',[ "fila" => $key]), $key);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'valor_tercer_punto_linealidad', trans('app.valorTercerPuntoLinealidadRequeridoCiclo',[ "fila" => $key]), $key);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'resultado_tercer_punto_linealidad', trans('app.resultadoTercerPuntoLinealidadRequeridoCiclo',[ "fila" => $key]), $key);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'valor_cuarto_punto_linealidad', trans('app.valorCuartoPuntoLinealidadRequeridoCiclo',[ "fila" => $key]), $key);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'resultado_cuarto_punto_linealidad', trans('app.resultadoCuartoPuntoLinealidadRequeridoCiclo',[ "fila" => $key]), $key);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'salidas_adicionales_diseno', trans('app.salidasAdicionalesRequeridoCiclo',[ "fila" => $key]), $key);
                if ($error) $aErrores[] = $error;
                
                // Para dispositivos_alteran_rpm, solo validamos si está presente
                if (isset($data['dispositivos_alteran_rpm'])) {
                    $error = $this->validarCampo($data, 'dispositivos_alteran_rpm', trans('app.dispositivosAlteranRpmRequeridoCiclo',[ "fila" => $key]), $key);
                    if ($error) $aErrores[] = $error;
                }
                
                $error = $this->validarCampo($data, 'falla_sistema_refrigeracion', trans('app.fallaSistemaRefrigeracionRequeridoCiclo',[ "fila" => $key]), $key);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'indicacion_mal_funcionamiento_motor', trans('app.malFuncionamientoMotorRequeridoCiclo',[ "fila" => $key]), $key);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'sistema_control_velocidad_motor', trans('app.sistemaControlVelocidadRequeridoCiclo',[ "fila" => $key]), $key);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'falla_temperatura_motor', trans('app.fallaTemperaturaMotorRequeridoCiclo',[ "fila" => $key]), $key);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'inestabilidad_durante_ciclos_medicion', trans('app.inestabilidadCiclosMedicionRequeridoCiclo',[ "fila" => $key]), $key);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'diferencias_aritmeticas', trans('app.diferenciasAritmeticasRequeridoCiclo',[ "fila" => $key]), $key);
                if ($error) $aErrores[] = $error;
                
                //if(is_null($data['temperatura_inicial_motor']) && $data['concepto_tecnico_vehiculo'] == 1){ $aErrores[] = trans('app.temperaturaInicialMotorRequeridoCiclo',[ "fila" => $key]); }
                //if(is_null($data['temperatura_final_motor'])){ $aErrores[] = trans('app.temperaturaFinalMotorRequeridoCiclo',[ "fila" => $key]); }
                
                $error = $this->validarCampo($data, 'velocidad_no_alcanzada_5_seg', trans('app.velocidadNoaAlcanzadaRequeridoCiclo',[ "fila" => $key]), $key);
                if ($error) $aErrores[] = $error;
                
                //if(is_null($data['rpm_velocidad_gobernada'])){ $aErrores[] = trans('app.rpmVelocidadGobernadaRequeridoCiclo',[ "fila" => $key]); }
                
                $error = $this->validarCampo($data, 'falla_subita_motor', trans('app.fallaSubitaMotorRequeridoCiclo',[ "fila" => $key]), $key);
                if ($error) $aErrores[] = $error;
                
                //if(is_null($data['resultado_ciclo_preliminar'])){ $aErrores[] = trans('app.resultadoCilcoPreliminarRequeridoCiclo',[ "fila" => $key]); }
                
                // Validaciones condicionales basadas en concepto_tecnico_vehiculo
                $esAprobado = isset($data['concepto_tecnico_vehiculo']) && $data['concepto_tecnico_vehiculo'] == 1;
                
                $error = $this->validarCampo($data, 'rpm_gobernada_ciclo_preliminar', trans('app.rpmGobernadaCicloPreliminarRequeridoCiclo',[ "fila" => $key]), $key, $esAprobado);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'resultado_opacidad_primer_ciclo', trans('app.resultadoOpacidadPrimerCicloRequeridoCiclo',[ "fila" => $key]), $key, $esAprobado);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'rpm_gobernada_primer_ciclo', trans('app.rpmGobernadaPrimerCicloRequeridoCiclo',[ "fila" => $key]), $key, $esAprobado);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'resultado_opacidad_segundo_ciclo', trans('app.resultadoOpacidadSegundoCicloRequeridoCiclo',[ "fila" => $key]), $key, $esAprobado);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'rpm_gobernada_segundo_ciclo', trans('app.rpmGobernadaSegundoCicloRequeridoCiclo',[ "fila" => $key]), $key, $esAprobado);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'resultado_opacidad_tercer_ciclo', trans('app.resultadoOpacidadTercerCicloRequeridoCiclo',[ "fila" => $key]), $key, $esAprobado);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'rpm_gobernada_tercer_ciclo', trans('app.rpmGobernadatercerCicloRequeridoCiclo',[ "fila" => $key]), $key, $esAprobado);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'resultado_final', trans('app.resultadoFinalRequeridoCiclo',[ "fila" => $key]), $key, $esAprobado);
                if ($error) $aErrores[] = $error;
                
                //if(is_null($data['potencia_motor'])){ $aErrores[] = trans('app.potenciaMotorRequeridoCiclo',[ "fila" => $key]); }

                break;


        }
        return $aErrores;

    }

    public function validarPrograma($data,$key){

        $programa = $data['id_programa'];

        $aErrores = array();
        $sNombrePrograma = Diccionario::where('id_diccionario','=',$programa);
        switch ($programa) {
            case 60:
                $error = $this->validarCampo($data, 'fecha_resolucion', trans('app.fechaResolucionRequerido',[ "fila" => $key]), $key);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'placa', trans('app.placaRequerido',[ "fila" => $key]), $key);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'numero_resolucion', trans('app.numeroResolucionRequerido',[ "fila" => $key]), $key);
                if ($error) $aErrores[] = $error;
                
                $error = $this->validarCampo($data, 'nit', trans('app.nitRequerido',[ "fila" => $key]), $key);
                if ($error) $aErrores[] = $error;
                break;
            case 61:
                //if(is_null($data['fecha_citacion'])){ $aErrores[] = trans('app.fechaProgramacionVisitaRequerida',[ "fila" => $key]); }
                //if(is_null($data['nit'])){ $aErrores[] = trans('app.nitRequerido',[ "fila" => $key]); }
                break;
            case 62:

                break;
            case 63:
                //if(is_null($data['cda'])){ $aErrores[] = trans('app.cdaRequerido',[ "fila" => $key]); }
                $error = $this->validarCampo($data, 'placa', trans('app.placaRequerido',[ "fila" => $key]), $key);
                if ($error) $aErrores[] = $error;
                
                //if(is_null($data['fecha_tecnico_mecanica'])){ $aErrores[] = trans('app.fechaTecnicoMecanicaRequerida',[ "fila" => $key]); }
                $error = $this->validarCampo($data, 'tecnico_mecanica', trans('app.respuestaTecnicoMecanicaRequerida',[ "fila" => $key]), $key);
                if ($error) $aErrores[] = $error;
                
                //if(is_null($data['fecha_citacion'])){ $aErrores[] = trans('app.fechaCitacionRequerida',[ "fila" => $key]); }
                break;


        }
        return $aErrores;

    }

    public function labelsPlantillaOperativos(){
        $labels = array(
            "tipo_ciclo",
            "dia_semana",
            "controlador",
            "inspector_realiza_prueba",
            "vr_pef_ltoe",
            "numero_serie_banco",
            "numero_serie_fisico",
            "numero_serie_electronico",
            "marca_equipo",
            "valor_span_bajo_hc",
            "resultado_de_vr_span_bajo_hc",
            "valor_span_bajo_co",
            "resultado_de_vr_span_bajo_co",
            "valor_span_bajo_co2",
            "resultado_de_vr_span_bajo_co2",
            "valor_span_alto_hc",
            "resultado_de_vr_span_alto_hc",
            "valor_span_alto_co",
            "resultado_de_vr_span_alto_co",
            "valor_span_alto_co2",
            "resultado_de_vr_span_alto_co2",
            "valor_primer_punto_linealidad",
            "resultado_primer_punto_linealidad",
            "valor_segundo_punto_linealidad",
            "resultado_segundo_punto_linealidad",
            "valor_tercer_punto_linealidad",
            "resultado_tercer_punto_linealidad",
            "valor_cuarto_punto_linealidad",
            "resultado_cuarto_punto_linealidad",
            "fecha_hora_ultima_verificacion_ajuste",
            "nombre_software",
            "version_software",
            "numero_consecutivo_prueba",
            "fecha_hora_inicio_prueba",
            "fecha_hora_final_prueba",
            "fecha_hora_aborto_prueba",
            "metodo_medicion_temperatura_motor",
            "temperatura_ambiente",
            "humedad_relativa",
            "causal_aborto_analisis",
            "nombre_razon_social_propietario",
            "tipo_documento",
            "numero_documento",
            "direccion",
            "telefono",
            "ciudad",
            "nombre_empresa",
            "marca",
            "linea",
            "ano_modelo",
            "placa",
            "cilindraje",
            "diseno",
            "tipo_motor",
            "clase",
            "servicio",
            "modo_transporte",
            "combustible",
            "numero_ejes",
            "capacidad",
            "b_carga",
            "numero_motor",
            "numero_vin_serie",
            "numero_licencia_transito",
            "kilometraje",
            "tecnico_mecanica",
            "numero_revision_tecnico_mecanica",
            "fecha_tecnico_mecanica",
            "cda",
            "potencia_motor",
            "fugas_tubo_escape",
            "fugas_silenciador",
            "accesorios_deformaciones_obstrucciones_tubo_escape",
            "ausencia_tapa_combustible_fugas",
            "ausencia_mal_estado_filtro_aire",
            "ausencia_tapa_aceite_fugas_aceite",
            "salidas_adicionales_diseno",
            "pcv",
            "presencia_humo_negro_azul",
            "dispositivos_alteran_rpm",
            "revoluciones_inestables",
            "falla_sistema_refrigeracion",
            "indicacion_mal_funcionamiento_motor",
            "sistema_control_velocidad_motor",
            "falla_temperatura_motor",
            "inestabilidad_durante_ciclos_medicion",
            "diferencias_aritmeticas",
            "generadores_ruido",
            "temperatura_inicial_motor",
            "temperatura_motor",
            "temperatura_final_motor",
            "velocidad_no_alcanzada_5_seg",
            "rpm_velocidad_gobernada",
            "falla_subita_motor",
            "rpm_ralenti",
            "rpm_ralenti_ciclo0",
            "resultado_ciclo_preliminar",
            "resultado_densidad_preliminar",
            "rpm_gobernada_ciclo_preliminar",
            "resultado_opacidad_primer_ciclo",
            "resultado_densidad_primer_ciclo",
            "rpm_gobernada_primer_ciclo",
            "resultado_opacidad_segundo_ciclo",
            "resultado_densidad_segundo_ciclo",
            "rpm_gobernada_segundo_ciclo",
            "resultado_opacidad_tercer_ciclo",
            "resultado_densidad_tercer_ciclo",
            "rpm_gobernada_tercer_ciclo",
            "resultado_final",
            "resultado_final_densidad",
            "hc_ralenti",
            "co_ralenti",
            "co2_ralenti",
            "o2_ralenti",
            "rpm_crucero",
            "hc_crucero",
            "co_crucero",
            "co2_crucero",
            "o2_crucero",
            "presencia_dilucion",
            "causa_rechazo",
            "concepto_tecnico_vehiculo",
            "fecha_actualizacion_equipo",
            "fecha_citacion",
            "tipo_operativo",
            "codigo_comparendo",
            "numero_comparendo",
            "agente_transito",
            "inmovilizacion",
        );
        return $labels;
    }

    public function labelsPlantillaAutorregulacion(){
        $labels = array(
            "tipo_ciclo",
            "dia_semana",
            "controlador",
            "inspector_realiza_prueba",
            "vr_pef_ltoe",
            "numero_serie_banco",
            "numero_serie_fisico",
            "numero_serie_electronico",
            "marca_equipo",
            "valor_span_bajo_hc",
            "resultado_de_vr_span_bajo_hc",
            "valor_span_bajo_co",
            "resultado_de_vr_span_bajo_co",
            "valor_span_bajo_co2",
            "resultado_de_vr_span_bajo_co2",
            "valor_span_alto_hc",
            "resultado_de_vr_span_alto_hc",
            "valor_span_alto_co",
            "resultado_de_vr_span_alto_co",
            "valor_span_alto_co2",
            "resultado_de_vr_span_alto_co2",
            "valor_primer_punto_linealidad",
            "resultado_primer_punto_linealidad",
            "valor_segundo_punto_linealidad",
            "resultado_segundo_punto_linealidad",
            "valor_tercer_punto_linealidad",
            "resultado_tercer_punto_linealidad",
            "valor_cuarto_punto_linealidad",
            "resultado_cuarto_punto_linealidad",
            "fecha_hora_ultima_verificacion_ajuste",
            "nombre_software",
            "version_software",
            "numero_consecutivo_prueba",
            "fecha_hora_inicio_prueba",
            "fecha_hora_final_prueba",
            "fecha_hora_aborto_prueba",
            "metodo_medicion_temperatura_motor",
            "temperatura_ambiente",
            "humedad_relativa",
            "causal_aborto_analisis",
            "nombre_razon_social_propietario",
            "tipo_documento",
            "numero_documento",
            "direccion",
            "telefono",
            "ciudad",
            "nombre_empresa",
            "marca",
            "linea",
            "ano_modelo",
            "placa",
            "cilindraje",
            "diseno",
            "tipo_motor",
            "clase",
            "servicio",
            "modo_transporte",
            "combustible",
            "numero_ejes",
            "capacidad",
            "numero_motor",
            "numero_vin_serie",
            "numero_licencia_transito",
            "kilometraje",
            "tecnico_mecanica",
            "numero_revision_tecnico_mecanica",
            "fecha_tecnico_mecanica",
            "cda",
            "potencia_motor",
            "fugas_tubo_escape",
            "fugas_silenciador",
            "accesorios_deformaciones_obstrucciones_tubo_escape",
            "ausencia_tapa_combustible_fugas",
            "ausencia_mal_estado_filtro_aire",
            "ausencia_tapa_aceite_fugas_aceite",
            "salidas_adicionales_diseno",
            "pcv",
            "presencia_humo_negro_azul",
            "dispositivos_alteran_rpm",
            "revoluciones_inestables",
            "falla_sistema_refrigeracion",
            "indicacion_mal_funcionamiento_motor",
            "sistema_control_velocidad_motor",
            "falla_temperatura_motor",
            "inestabilidad_durante_ciclos_medicion",
            "diferencias_aritmeticas",
            "generadores_ruido",
            "temperatura_inicial_motor",
            "temperatura_motor",
            "temperatura_final_motor",
            "velocidad_no_alcanzada_5_seg",
            "rpm_velocidad_gobernada",
            "falla_subita_motor",
            "rpm_ralenti",
            "rpm_ralenti_ciclo0",
            "resultado_ciclo_preliminar",
            "resultado_densidad_preliminar",
            "rpm_gobernada_ciclo_preliminar",
            "resultado_opacidad_primer_ciclo",
            "resultado_densidad_primer_ciclo",
            "rpm_gobernada_primer_ciclo",
            "resultado_opacidad_segundo_ciclo",
            "resultado_densidad_segundo_ciclo",
            "rpm_gobernada_segundo_ciclo",
            "resultado_opacidad_tercer_ciclo",
            "resultado_densidad_tercer_ciclo",
            "rpm_gobernada_tercer_ciclo",
            "resultado_final",
            "resultado_final_densidad",
            "hc_ralenti",
            "co_ralenti",
            "co2_ralenti",
            "o2_ralenti",
            "rpm_crucero",
            "hc_crucero",
            "co_crucero",
            "co2_crucero",
            "o2_crucero",
            "presencia_dilucion",
            "causa_rechazo",
            "concepto_tecnico_vehiculo",
            "fecha_actualizacion_equipo",
            "fecha_citacion",
        );
        return $labels;
    }

    public function labelsPlantillaRequerimientos(){
        $labels = array(
            "tipo_ciclo",
            "dia_semana",
            "controlador",
            "inspector_realiza_prueba",
            "vr_pef_ltoe",
            "numero_serie_banco",
            "numero_serie_fisico",
            "numero_serie_electronico",
            "marca_equipo",
            "valor_span_bajo_hc",
            "resultado_de_vr_span_bajo_hc",
            "valor_span_bajo_co",
            "resultado_de_vr_span_bajo_co",
            "valor_span_bajo_co2",
            "resultado_de_vr_span_bajo_co2",
            "valor_span_alto_hc",
            "resultado_de_vr_span_alto_hc",
            "valor_span_alto_co",
            "resultado_de_vr_span_alto_co",
            "valor_span_alto_co2",
            "resultado_de_vr_span_alto_co2",
            "valor_primer_punto_linealidad",
            "resultado_primer_punto_linealidad",
            "valor_segundo_punto_linealidad",
            "resultado_segundo_punto_linealidad",
            "valor_tercer_punto_linealidad",
            "resultado_tercer_punto_linealidad",
            "valor_cuarto_punto_linealidad",
            "resultado_cuarto_punto_linealidad",
            "fecha_hora_ultima_verificacion_ajuste",
            "nombre_software",
            "version_software",
            "numero_consecutivo_prueba",
            "fecha_hora_inicio_prueba",
            "fecha_hora_final_prueba",
            "fecha_hora_aborto_prueba",
            "metodo_medicion_temperatura_motor",
            "temperatura_ambiente",
            "humedad_relativa",
            "causal_aborto_analisis",
            "nombre_razon_social_propietario",
            "tipo_documento",
            "numero_documento",
            "direccion",
            "telefono",
            "ciudad",
            "nombre_empresa",
            "marca",
            "linea",
            "ano_modelo",
            "placa",
            "cilindraje",
            "diseno",
            "tipo_motor",
            "clase",
            "servicio",
            "modo_transporte",
            "combustible",
            "numero_ejes",
            "capacidad",
            "numero_motor",
            "numero_vin_serie",
            "numero_licencia_transito",
            "kilometraje",
            "tecnico_mecanica",
            "numero_revision_tecnico_mecanica",
            "fecha_tecnico_mecanica",
            "cda",
            "potencia_motor",
            "fugas_tubo_escape",
            "fugas_silenciador",
            "accesorios_deformaciones_obstrucciones_tubo_escape",
            "ausencia_tapa_combustible_fugas",
            "ausencia_mal_estado_filtro_aire",
            "ausencia_tapa_aceite_fugas_aceite",
            "salidas_adicionales_diseno",
            "pcv",
            "presencia_humo_negro_azul",
            "dispositivos_alteran_rpm",
            "revoluciones_inestables",
            "falla_sistema_refrigeracion",
            "indicacion_mal_funcionamiento_motor",
            "sistema_control_velocidad_motor",
            "falla_temperatura_motor",
            "inestabilidad_durante_ciclos_medicion",
            "diferencias_aritmeticas",
            "generadores_ruido",
            "temperatura_inicial_motor",
            "temperatura_motor",
            "temperatura_final_motor",
            "velocidad_no_alcanzada_5_seg",
            "rpm_velocidad_gobernada",
            "falla_subita_motor",
            "rpm_ralenti",
            "rpm_ralenti_ciclo0",
            "resultado_ciclo_preliminar",
            "resultado_densidad_preliminar",
            "rpm_gobernada_ciclo_preliminar",
            "resultado_opacidad_primer_ciclo",
            "resultado_densidad_primer_ciclo",
            "rpm_gobernada_primer_ciclo",
            "resultado_opacidad_segundo_ciclo",
            "resultado_densidad_segundo_ciclo",
            "rpm_gobernada_segundo_ciclo",
            "resultado_opacidad_tercer_ciclo",
            "resultado_densidad_tercer_ciclo",
            "rpm_gobernada_tercer_ciclo",
            "resultado_final",
            "resultado_final_densidad",
            "hc_ralenti",
            "co_ralenti",
            "co2_ralenti",
            "o2_ralenti",
            "rpm_crucero",
            "hc_crucero",
            "co_crucero",
            "co2_crucero",
            "o2_crucero",
            "presencia_dilucion",
            "causa_rechazo",
            "concepto_tecnico_vehiculo",
            "fecha_actualizacion_equipo",
            "fecha_citacion",
            "radicado_forest"

        );
        return $labels;
    }

    public function labelsPlantillaConcesionarios(){
        $labels = array(
            "tipo_ciclo",
            "dia_semana",
            "controlador",
            "inspector_realiza_prueba",
            "nit",
            "vr_pef_ltoe",
            "numero_serie_banco",
            "numero_serie_fisico",
            "numero_serie_electronico",
            "marca_equipo",
            "valor_span_bajo_hc",
            "resultado_de_vr_span_bajo_hc",
            "valor_span_bajo_co",
            "resultado_de_vr_span_bajo_co",
            "valor_span_bajo_co2",
            "resultado_de_vr_span_bajo_co2",
            "valor_span_alto_hc",
            "resultado_de_vr_span_alto_hc",
            "valor_span_alto_co",
            "resultado_de_vr_span_alto_co",
            "valor_span_alto_co2",
            "resultado_de_vr_span_alto_co2",
            "valor_primer_punto_linealidad",
            "resultado_primer_punto_linealidad",
            "valor_segundo_punto_linealidad",
            "resultado_segundo_punto_linealidad",
            "valor_tercer_punto_linealidad",
            "resultado_tercer_punto_linealidad",
            "valor_cuarto_punto_linealidad",
            "resultado_cuarto_punto_linealidad",
            "fecha_hora_ultima_verificacion_ajuste",
            "nombre_software",
            "version_software",
            "numero_consecutivo_prueba",
            "fecha_hora_inicio_prueba",
            "fecha_hora_final_prueba",
            "fecha_hora_aborto_prueba",
            "metodo_medicion_temperatura_motor",
            "temperatura_ambiente",
            "humedad_relativa",
            "causal_aborto_analisis",
            "fecha_citacion",
            "marca",
            "linea",
            "ano_modelo",
            "cilindraje",
            "diseno",
            "tipo_motor",
            "clase",
            "modo_transporte",
            "combustible",
            "numero_ejes",
            "capacidad",
            "b_carga",
            "numero_motor",
            "numero_vin_serie",
            "potencia_motor",
            "fugas_tubo_escape",
            "fugas_silenciador",
            "accesorios_deformaciones_obstrucciones_tubo_escape",
            "ausencia_tapa_combustible_fugas",
            "ausencia_mal_estado_filtro_aire",
            "ausencia_tapa_aceite_fugas_aceite",
            "salidas_adicionales_diseno",
            "pcv",
            "presencia_humo_negro_azul",
            "dispositivos_alteran_rpm",
            "revoluciones_inestables",
            "falla_sistema_refrigeracion",
            "indicacion_mal_funcionamiento_motor",
            "sistema_control_velocidad_motor",
            "falla_temperatura_motor",
            "inestabilidad_durante_ciclos_medicion",
            "diferencias_aritmeticas",
            "generadores_ruido",
            "temperatura_inicial_motor",
            "temperatura_motor",
            "temperatura_final_motor",
            "velocidad_no_alcanzada_5_seg",
            "rpm_velocidad_gobernada",
            "falla_subita_motor",
            "rpm_ralenti",
            "rpm_ralenti_ciclo0",
            "resultado_ciclo_preliminar",
            "resultado_densidad_preliminar",
            "rpm_gobernada_ciclo_preliminar",
            "resultado_opacidad_primer_ciclo",
            "resultado_densidad_primer_ciclo",
            "rpm_gobernada_primer_ciclo",
            "resultado_opacidad_segundo_ciclo",
            "resultado_densidad_segundo_ciclo",
            "rpm_gobernada_segundo_ciclo",
            "resultado_opacidad_tercer_ciclo",
            "resultado_densidad_tercer_ciclo",
            "rpm_gobernada_tercer_ciclo",
            "resultado_final",
            "resultado_final_densidad",
            "hc_ralenti",
            "co_ralenti",
            "co2_ralenti",
            "o2_ralenti",
            "rpm_crucero",
            "hc_crucero",
            "co_crucero",
            "co2_crucero",
            "o2_crucero",
            "presencia_dilucion",
            "causa_rechazo",
            "concepto_tecnico_vehiculo",
            "fecha_actualizacion_equipo",
            "radicado_forest",
        );
        return $labels;
    }

    public function limpiarCiclo($data){

        $tipo_ciclo = $data['tipo_ciclo'];

        switch ($tipo_ciclo) {
            case 3:
                $data['valor_primer_punto_linealidad'] =
                $data['resultado_primer_punto_linealidad'] =
                $data['valor_segundo_punto_linealidad'] =
                $data['resultado_segundo_punto_linealidad'] =
                $data['valor_tercer_punto_linealidad'] =
                $data['resultado_tercer_punto_linealidad'] =
                $data['valor_cuarto_punto_linealidad'] =
                $data['resultado_cuarto_punto_linealidad'] =
                $data['dispositivos_alteran_rpm'] =
                $data['falla_sistema_refrigeracion'] =
                $data['indicacion_mal_funcionamiento_motor'] =
                $data['sistema_control_velocidad_motor'] =
                $data['falla_temperatura_motor'] =
                $data['inestabilidad_durante_ciclos_medicion'] =
                $data['diferencias_aritmeticas'] =
                $data['temperatura_final_motor'] =
                $data['velocidad_no_alcanzada_5_seg'] =
                $data['rpm_velocidad_gobernada'] =
                $data['falla_subita_motor'] =
                $data['resultado_ciclo_preliminar'] =
                $data['rpm_gobernada_ciclo_preliminar'] =
                $data['resultado_opacidad_primer_ciclo'] =
                $data['rpm_gobernada_primer_ciclo'] =
                $data['resultado_opacidad_segundo_ciclo'] =
                $data['rpm_gobernada_segundo_ciclo'] =
                $data['resultado_opacidad_tercer_ciclo'] =
                $data['rpm_gobernada_tercer_ciclo'] =
                $data['resultado_final'] =
                $data['rpm_crucero'] =
                $data['pcv'] =
                $data['hc_crucero'] =
                $data['co_crucero'] =
                $data['co2_crucero'] =
                $data['o2_crucero'] =
                $data['presencia_dilucion'] =
                $data['potencia_motor'] = NULL;
                $data['metodo_medicion_temperatura_motor'] = 2;
                break;
            case 2:
                $data['valor_primer_punto_linealidad'] =
                $data['resultado_primer_punto_linealidad'] =
                $data['valor_segundo_punto_linealidad'] =
                $data['resultado_segundo_punto_linealidad'] =
                $data['valor_tercer_punto_linealidad'] =
                $data['resultado_tercer_punto_linealidad'] =
                $data['valor_cuarto_punto_linealidad'] =
                $data['resultado_cuarto_punto_linealidad'] =
                $data['dispositivos_alteran_rpm'] =
                $data['indicacion_mal_funcionamiento_motor'] =
                $data['sistema_control_velocidad_motor'] =
                $data['falla_temperatura_motor'] =
                $data['inestabilidad_durante_ciclos_medicion'] =
                $data['diferencias_aritmeticas'] =
                $data['temperatura_final_motor'] =
                $data['velocidad_no_alcanzada_5_seg'] =
                $data['rpm_velocidad_gobernada'] =
                $data['falla_subita_motor'] =
                $data['resultado_ciclo_preliminar'] =
                $data['rpm_gobernada_ciclo_preliminar'] =
                $data['resultado_opacidad_primer_ciclo'] =
                $data['rpm_gobernada_primer_ciclo'] =
                $data['resultado_opacidad_segundo_ciclo'] =
                $data['rpm_gobernada_segundo_ciclo'] =
                $data['resultado_opacidad_tercer_ciclo'] =
                $data['rpm_gobernada_tercer_ciclo'] =
                $data['resultado_final'] =
                $data['diseno'] =
                $data['potencia_motor'] = NULL;

                break;
            case 1:

                $data['valor_span_bajo_hc'] =
                $data['resultado_de_vr_span_bajo_hc'] =
                $data['valor_span_bajo_co'] =
                $data['resultado_de_vr_span_bajo_co'] =
                $data['valor_span_bajo_co2'] =
                $data['resultado_de_vr_span_bajo_co2'] =
                $data['valor_span_alto_hc'] =
                $data['resultado_de_vr_span_alto_hc'] =
                $data['valor_span_alto_co'] =
                $data['resultado_de_vr_span_alto_co'] =
                $data['valor_span_alto_co2'] =
                $data['resultado_de_vr_span_alto_co2'] =
                $data['pcv'] =
                $data['hc_ralenti'] =
                $data['co_ralenti'] =
                $data['co2_ralenti'] =
                $data['o2_ralenti'] =
                $data['rpm_crucero'] =
                $data['hc_crucero'] =
                $data['co_crucero'] =
                $data['co2_crucero'] =
                $data['o2_crucero'] =
                $data['presencia_dilucion'] =
                $data['tipo_motor'] =
                $data['diseno'] = NULL;
                $data['metodo_medicion_temperatura_motor'] = 2;


                break;


        }
        return $data;

    }

    /**
     * Busca una línea de vehículo usando múltiples estrategias de validación
     * 
     * @param mixed $codigoLinea El código de línea a buscar
     * @param object $marca La marca del vehículo
     * @param bool $bWebService Si es una llamada desde web service
     * @param int $idPrograma El ID del programa
     * @return object|null La línea encontrada o null si no se encuentra
     */
    private function buscarLineaVehiculo($codigoLinea, $marca, $bWebService, $idPrograma)
    {
        $linea = null;
        
        // Asegurar que se use la conexión data_storage
        // Los modelos Linea y Marca ya tienen protected $connection = 'data_storage'
        
        if($bWebService && $idPrograma != 60){
            // Para web service, intentar primero con codigo_web_service
            $linea = Linea::where('codigo_web_service', '=', $codigoLinea)
                ->where('id_estado', '=', 1)
                ->first();
            
            // Si no se encuentra, intentar con codigo_linea como respaldo
            if(!$linea){
                $linea = Linea::where('codigo_linea', '=', $codigoLinea)
                    ->where('id_estado', '=', 1)
                    ->first();
            }
        } else {
            // Para otros casos, intentar múltiples estrategias
            // 1. Buscar por codigo_linea con marca
            if($marca){
                $linea = Linea::where('codigo_linea', '=', $codigoLinea)
                    ->where('id_estado', '=', 1)
                    ->where('id_marca', '=', $marca->id)
                    ->first();
            }
            
            // 2. Si no se encuentra, intentar por codigo_web_service con marca
            if(!$linea && $marca){
                $linea = Linea::where('codigo_web_service', '=', $codigoLinea)
                    ->where('id_estado', '=', 1)
                    ->where('id_marca', '=', $marca->id)
                    ->first();
            }
            
            // 3. Si no se encuentra, intentar solo con codigo_linea (sin filtrar por marca)
            if(!$linea){
                $linea = Linea::where('codigo_linea', '=', $codigoLinea)
                    ->where('id_estado', '=', 1)
                    ->first();
                
                // Si se encuentra sin marca, verificar que pertenezca a la marca si existe
                if($linea && $marca && $linea->id_marca != $marca->id){
                    $linea = null; // No pertenece a la marca, descartar
                }
            }
            
            // 4. Si no se encuentra, intentar solo con codigo_web_service (sin filtrar por marca)
            if(!$linea){
                $linea = Linea::where('codigo_web_service', '=', $codigoLinea)
                    ->where('id_estado', '=', 1)
                    ->first();
                
                // Si se encuentra sin marca, verificar que pertenezca a la marca si existe
                if($linea && $marca && $linea->id_marca != $marca->id){
                    $linea = null; // No pertenece a la marca, descartar
                }
            }
        }
        
        return $linea;
    }

    /**
     * Método público para testing que simula la validación de línea
     * 
     * @param array $data Los datos del vehículo
     * @param object $marca La marca del vehículo
     * @return void
     */
    public function simularValidacionLinea(&$data, $marca)
    {
        $bWebService = true;
        $idPrograma = $data['id_programa'];
        
        // Buscar línea usando el método auxiliar
        $linea = $this->buscarLineaVehiculo($data['linea'], $marca, $bWebService, $idPrograma);
        
        if($linea){
            // Actualizar el campo linea con codigo_linea para que se guarde correctamente en la base
            $data['linea'] = $linea->codigo_linea;
        }
    }


    /**
     * Limpia y normaliza los datos antes de la inserción en base de datos
     * Solo limpia espacios y convierte valores problemáticos, sin validaciones estrictas
     * 
     * @param array $data Array de datos a limpiar
     * @return array Array de datos limpios
     */
    private function limpiarDatosParaInsercion($data)
    {
        foreach ($data as $key => $value) {
            // Limpiar espacios en blanco al inicio y final
            if (is_string($value)) {
                // Normalizar NBSP y dobles espacios
                $value = str_replace("\xC2\xA0", ' ', $value); // NBSP a espacio normal
                $value = preg_replace('~\s+~', ' ', $value);
                $value = trim($value);
                // Quitar posibles delimitadores que rompan regex
                if ($key === 'controlador') {
                    $value = str_replace(['/', '\\'], ' ', $value);
                }
                // Normalizar separadores de fecha tipo dd/mm/yyyy o dd-mm-yyyy a formato ISO
                if ($key === 'fecha_resolucion') {
                    $value = $this->normalizarFechaSimple($value);
                }
            }

            // Solo convertir a null valores que realmente están vacíos o son problemáticos para SQL
            // No convertir valores numéricos válidos como "0" o "20"
            if ($value === '' || $value === ' ' || 
                (is_string($value) && trim($value) === '') ||
                $value === 'N/A' || $value === 'n/a' || $value === 'NA') {
                $data[$key] = null;
            } else {
                // Mantener el valor original, solo limpio de espacios
                $data[$key] = $value;
            }
        }

        // Mapeo de campos alternativos para compatibilidad con datos históricos
        // Si temperatura_inicial_motor está vacío pero temperatura_motor tiene valor, copiarlo
        if (empty($data['temperatura_inicial_motor']) && !empty($data['temperatura_motor'])) {
            $data['temperatura_inicial_motor'] = $data['temperatura_motor'];
        }
        
        // Si rpm_ralenti está vacío pero rpm_ralenti_ciclo0 tiene valor, copiarlo
        if (empty($data['rpm_ralenti']) && !empty($data['rpm_ralenti_ciclo0'])) {
            $data['rpm_ralenti'] = $data['rpm_ralenti_ciclo0'];
        }

        return $data;
    }

    /**
     * Normaliza fechas sencillas a formato ISO Y-m-d
     * Acepta: d/m/Y, d-m-Y, Y/m/d, Y-m-d
     */
    private function normalizarFechaSimple($valor)
    {
        if (empty($valor)) return null;
        $valor = trim($valor);
        $formatos = ['d/m/Y', 'd-m-Y', 'Y/m/d', 'Y-m-d'];
        foreach ($formatos as $formato) {
            $fecha = \DateTime::createFromFormat($formato, $valor);
            if ($fecha !== false) {
                return $fecha->format('Y-m-d');
            }
        }
        return $valor; // devolver tal cual si no coincide; validación lo rechazará si es inválido
    }


}
