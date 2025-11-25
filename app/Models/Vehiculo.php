<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class Vehiculo extends Model
{
    /**
     * La conexión de base de datos utilizada por el modelo.
     *
     * @var string
     */
    protected $connection = 'data_storage';

    /**
     * El nombre de la tabla asociada al modelo.
     *
     * @var string
     */
    protected $table = 'conf_vehiculos';
    
    /**
     * Boot del modelo para asegurar que siempre se use el schema correcto
     */
    protected static function boot()
    {
        parent::boot();
        
        // Establecer el search_path antes de cualquier operación de base de datos
        static::creating(function ($model) {
            $schema = config('database.connections.data_storage.search_path', env('DATA_STORAGE_DB_PREFIX', 'public'));
            $connection = $model->getConnection();
            $connection->statement("SET search_path TO {$schema}, public");
        });
        
        static::updating(function ($model) {
            $schema = config('database.connections.data_storage.search_path', env('DATA_STORAGE_DB_PREFIX', 'public'));
            $connection = $model->getConnection();
            $connection->statement("SET search_path TO {$schema}, public");
        });
    }

    protected $fillable = [
        "id_programa",
        "id_usuario_externo",
        "tipo_ciclo",
        "dia_semana",
        "controlador",
        "inspector_realiza_prueba",
        "nit",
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
        "clase",
        "servicio",
        "modo_transporte",
        "combustible",
        "numero_motor",
        "numero_vin_serie",
        "numero_licencia_transito",
        "kilometraje",
        "numero_revision_tecnico_mecanica",
        "fecha_tecnico_mecanica",
        "tecnico_mecanica",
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
        "resultado_ciclo_preliminar",
        "rpm_gobernada_ciclo_preliminar",
        "resultado_opacidad_primer_ciclo",
        "rpm_gobernada_primer_ciclo",
        "resultado_opacidad_segundo_ciclo",
        "rpm_gobernada_segundo_ciclo",
        "resultado_opacidad_tercer_ciclo",
        "rpm_gobernada_tercer_ciclo",
        "resultado_final",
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
        "infraccion",
        "numero_comparendo",
        "inmovilizacion",
        "observaciones",
        "cda",
        "fecha_actualizacion_equipo",
        "created_at",
        "updated_at",
        "fecha_citacion",
        "nombre_anexo",
        "archivo_anexo",
        "radicado_forest",
        "id_usuario",
        "id_usuario_web_service",
        "id_estado",
        "id_visita",
        "b_herramienta",
        "modificaciones_motor",
        "tipo_operativo",
        "proveniencia",
        "capacidad",
        "numero_ejes",
        "codigo_comparendo",
        "placa_agente",
        "resultado_densidad_primer_ciclo",
        "resultado_densidad_segundo_ciclo",
        "resultado_densidad_tercer_ciclo",
        "resultado_final_densidad",
        "b_carga",
        "resultado_densidad_preliminar",
        "punto_type",
        "punto_id",
        "b_prueba_revisada_alerta",
        "bConvertidorCatalitico",
        "id_sede",
        "fecha_matricula",
        "ausencia_silenciador",
        "decreto_840",
        "restriccion_vehicular",
        "decreto_1552",
        "rpm_ralenti_ciclo0",
        "rpm_ralenti_ciclo1",
        "rpm_ralenti_ciclo2",
        "rpm_ralenti_ciclo3",
        "pico_y_placa_ambiental",

        // Nuevas columnas 2024
        "nombre_entidad_cda", // Nombre de Entidad o Nombre CDA
        "clase_cda", // Clase de CDA
        "persona_contacto_cda", // Persona de contacto del CDA
        "id_inspector_prueba", // Identificación Inspector que Realiza Prueba
        "expediente_autoridad_ambiental", // No. Expediente de la Autoridad Ambiental
        "total_equipos_opacimetros", // Número total equipos opacímetros
        "total_equipos_analizadores_chispa", // Número total equipos analizadores (motores encendidos por chispa)
        "total_equipos_analizadores_motos_4t", // Número total equipos analizadores (motos 4T)
        "total_equipos_analizadores_motos_2t", // Número total equipos analizadores (motos 2T)
        "fecha_hora_verificacion_gases", // Fecha y hora última verificación de gases / linealidad
        "fecha_matricula_inicial", // Fecha de Matricula Inicial del Vehículo
        "vigencia_rtm", // Vigencia de RTM
        "numero_rtm", // No. DE RTM
        "fecha_expedicion_rtm", // Fecha de expedición de RTM
        "descarga_vertical_emisiones", // Descarga vertical de emisiones
        "deformaciones_tubo_escape", // Accesorios o deformaciones en el tubo de escape que no permitan la instalación sistema de muestreo
        "coeficiente_densidad_humo_preliminar", // Resultado de coeficiente de densidad de humo Preliminar
        "densidad_humo_primer_ciclo", // Resultado de densidad de humo Primer ciclo
        "densidad_humo_segundo_ciclo", // Resultado de densidad de humo Segundo ciclo
        "densidad_humo_tercer_ciclo", // Resultado de densidad de humo Tercer ciclo
        "promedio_densidad_humo_extincion", // Resultado de promedio de densidad de humo de Extinción
        "actualizacion", // Actualización
        'causa_rechazo_array',
    ];


    public static function aplicarValidaciones($aVehiculos){
        $aValidaciones = ValidacionVariable::join('conf_validaciones_ciclos','conf_validaciones_ciclos.id_validacion','=','conf_validaciones_variables.id')
        ->join('conf_variables','conf_variables.id','=','conf_validaciones_variables.id_variable')
        ->where('conf_validaciones_variables.id_estado','=',1)
        ->where('conf_validaciones_ciclos.id_estado','=',1)
        ->where('conf_variables.id_estado','=',1)
        ->select('conf_variables.label_vehiculos','conf_validaciones_ciclos.*')
        ->get();

        $aCiclos = array(94,93,95);
        foreach($aValidaciones as $validacion){
            $label = $validacion->label_vehiculos;
            foreach($aVehiculos as $vehiculo){
                if(isset($vehiculo->$label) && ($aCiclos[$vehiculo->tipo_ciclo-1] == $validacion->id_ciclo)){
                  $vehiculoVariableValido = VehiculoVariableValido::where('id_vehiculo',$vehiculo->id)->where('label_vehiculos',$label)->where('id_estado',1)->get();

                    switch($validacion->id_operador){
                        case 52:
                            if($vehiculo->$label >= $validacion->limite_inferior && $vehiculo->$label <= $validacion->limite_superior){

                            }else{
                              if (count($vehiculoVariableValido) === 0) {
                                $vehiculo->bCamposInvalidos = true;
                                $newLabel = 'v_'.$label;
                                $vehiculo->$newLabel =  $vehiculo->$label;
                                $vehiculo->$label = '<label class="inactivo-estado">'.$vehiculo->$label.'</label><label class="d-none">dato-invalido</label>';                                
                              }
                            }
                        break;
                        case 53:
                            if($vehiculo->$label >= $validacion->limite_inferior && count($vehiculoVariableValido) === 0){
                                $vehiculo->bCamposInvalidos = true;
                                $newLabel = 'v_'.$label;
                                $vehiculo->$newLabel =  $vehiculo->$label;
                                $vehiculo->$label = '<label class="inactivo-estado">'.$vehiculo->$label.'</label><label class="d-none">dato-invalido</label>';
                            }
                        break;
                        case 54:
                            if($vehiculo->$label > $validacion->limite_inferior && count($vehiculoVariableValido) === 0){
                                $vehiculo->bCamposInvalidos = true;
                                $newLabel = 'v_'.$label;
                                $vehiculo->$newLabel =  $vehiculo->$label;
                                $vehiculo->$label = '<label class="inactivo-estado">'.$vehiculo->$label.'</label><label class="d-none">dato-invalido</label>';
                            }
                        break;
                        case 55:
                            if($vehiculo->$label <= $validacion->limite_inferior && count($vehiculoVariableValido) === 0){
                                $vehiculo->bCamposInvalidos = true;
                                $newLabel = 'v_'.$label;
                                $vehiculo->$newLabel =  $vehiculo->$label;
                                $vehiculo->$label = '<label class="inactivo-estado">'.$vehiculo->$label.'</label><label class="d-none">dato-invalido</label>';
                            }
                        break;
                        case 56:
                            if($vehiculo->$label < $validacion->limite_inferior && count($vehiculoVariableValido) === 0){
                                $vehiculo->bCamposInvalidos = true;
                                $newLabel = 'v_'.$label;
                                $vehiculo->$newLabel =  $vehiculo->$label;
                                $vehiculo->$label = '<label class="inactivo-estado">'.$vehiculo->$label.'</label><label class="d-none">dato-invalido</label>';
                            }
                        break;
                        case 57:
                            if($vehiculo->$label != $validacion->limite_inferior && count($vehiculoVariableValido) === 0){
                                $vehiculo->bCamposInvalidos = true;
                                $newLabel = 'v_'.$label;
                                $vehiculo->$newLabel =  $vehiculo->$label;
                                $vehiculo->$label = '<label class="inactivo-estado">'.$vehiculo->$label.'</label><label class="d-none">dato-invalido</label>';
                            }
                        break;
                        case 58:
                            if($vehiculo->$label == $validacion->limite_inferior && count($vehiculoVariableValido) === 0){
                                $vehiculo->bCamposInvalidos = true;
                                $newLabel = 'v_'.$label;
                                $vehiculo->$newLabel =  $vehiculo->$label;
                                $vehiculo->$label = '<label class="inactivo-estado">'.$vehiculo->$label.'</label><label class="d-none">dato-invalido</label>';
                            }
                        break;
                    }
                }
            }
        }
        return $aVehiculos;

    }


    public function id_visita_fn(){
        return $this->belongsTo(VisitaDetalle::class, 'id_visita', 'id')->select('fecha AS campo')->first();
    }

    public function punto() {
      return $this->morphTo();
    }
    public function punto_id_fn(){
      $oPunto = Vehiculo::where('id',$this->id)->with('punto')->first();
      $oPunto->campo = $oPunto->punto->nombre;
      return $oPunto;
    }

    public static function consultaIndicadoresPruebas($fechaInicio, $fechaFin, $idPrograma = null, $concepto = null, $distinct = null){

        $query = self::leftJoin('visita_detalle','visita_detalle.id','conf_vehiculos.id_visita')
        ->leftJoin('visita', 'visita.id', '=', 'visita_detalle.id_visita')
        ->leftJoin('conf_puntos_operativos AS punto_visita', 'punto_visita.id', '=', 'visita.id_punto_operativo')
        ->leftJoin('usuarios_externos', 'usuarios_externos.id', '=', 'visita.id_usuario_externo')
        ->leftJoin('conf_puntos_operativos AS punto_usuario', 'punto_usuario.id', '=', 'usuarios_externos.id_punto_operativo')
        ->where('fecha_hora_inicio_prueba','>=',$fechaInicio)
        ->where('fecha_hora_inicio_prueba','<=',$fechaFin)
        ->where(function($query) {
            $query->whereNotNull('conf_vehiculos.id_visita')
                  ->orWhere('conf_vehiculos.b_herramienta', false);
        });

        if (isset($distinct)) {
            $query->distinct($distinct);
        }

        if (isset($idPrograma)) {
            $query->where('conf_vehiculos.id_programa', $idPrograma);
        }

        if (isset($concepto)){
            $query->where('conf_vehiculos.concepto_tecnico_vehiculo', $concepto);
        }

        return $query;
    }

    public function nombreMarca() {
      return $this->belongsTo(Marca::class, 'marca');
    }

    public function nombreLinea() {
      return $this->belongsTo(Linea::class, 'linea');
    }

    public function nombreClase() {
      return $this->belongsTo(Clase::class, 'clase');
    }

    public function programa() {
      return $this->belongsTo(Diccionario::class, 'id_programa', 'id_diccionario');
    }

    public function codigoResolucionVigente() {

    }

    public function resolucionVigente() {
        $resolucionesVigentes = $this->hasMany(VehiculoResolucion::class, 'placa', 'placa')
        ->where('id_estado', 1)
        ->get()->map(function($vehiculoResolucion) {
            $vehiculoResolucion->fecha_fin = $vehiculoResolucion->resolucion->fecha_fin;
            $vehiculoResolucion->resolucion = $vehiculoResolucion->resolucion->resolucion;
            return $vehiculoResolucion;
        });

        $fechaMaxima = $resolucionesVigentes->max('fecha_fin');

        $resolucion = $resolucionesVigentes->where('fecha_fin', $fechaMaxima)->first();
        return $resolucion;
    }

  public function visitaDetalle() {
    return $this->hasOne(VisitaDetalle::class, 'id', 'id_visita');
  }

  public function scopeTipoPrograma($query, $id_programa) {
    if(gettype($id_programa) == "array"){
      return $query->whereIn($this->table.'.id_programa', $id_programa);
    }else{
      return $query->where($this->table.'.id_programa', $id_programa);
    }
    
  }
  
  public function scopeNoPrograma($query, $id_programa) {
    return $query->where($this->table.'.id_programa','<>', $id_programa);
  }

  public function scopeUltimaFecha($query, $class) {
    return $query->join('visita_detalle', 'visita_detalle.id', 'conf_vehiculos.id_visita')
      ->join('visita', 'visita.id', 'visita_detalle.id_visita')
      ->where('conf_vehiculos.punto_type', $class)
      ->groupBy('conf_vehiculos.id', 'visita.punto_id')
      ->select('conf_vehiculos.id AS id_prueba', DB::raw('MAX(fecha_hora_final_prueba) AS ultima_fecha'), 'visita.punto_id');
  }

  public function nombreCiudad() {
    return $this->hasOne(Ciudad::class, 'id_runt', 'ciudad');
  }

  public function tipoCombustible() {
    return $this->hasOne(TipoCombustible::class, 'id', 'combustible');
  }

  public function nombreModoTransporte() {
    return $this->hasOne(ModoTransporte::class, 'id', 'modo_transporte');
  }

  public function tipoServicio() {
    return $this->hasOne(TipoServicio::class, 'id', 'servicio');
  }

  public function nombreTipoDocumento() {
    return $this->hasOne(TipoDocumento::class, 'id', 'tipo_documento');
  }

  public function nombreCda() {
    return $this->hasOne(ListaCda::class, 'id', 'cda');
  }

  public function sede() {
    return $this->hasOne(Sede::class, 'id', 'id_sede');
  }

  public function nombreProveniencia() {
    return $this->hasOne(Diccionario::class, 'id_diccionario', 'proveniencia');
  }

  public function usuario() {
    return $this->hasOne(User::class, 'id', 'id_usuario');
  }

  public function scopePruebasCatalogo($query) {
    $query->where(function($query) {
      $query->whereNotNull('id_visita')
        ->orWhere('b_herramienta', false);
    });
  }

  public function tercero() {
    return $this->hasOne(UsuariosExternos::class, 'id', 'id_usuario_externo');
  }

  public function scopeInfoVehiculo($query) {
    $query->with('nombreClase', 'tipoCombustible', 'nombreLinea', 'nombreMarca', 'nombreModoTransporte', 'tipoServicio','nombreCiudad','nombreTipoDocumento',
      'visitaDetalle.visita.punto.ubicacion.direccion.avenida', 'usuario', 'tercero','programa');
  }

  public function scopeConTercero($query, $id_tercero) {
    $query->whereIn('id_usuario_externo', $id_tercero);
  }

  public function scopeTerceroIndicadores($query, $id_tercero) {
    $query->where('id_usuario_externo', $id_tercero)->orWhereHas('visitaDetalle.visita', function($query) use($id_tercero){
      $query->filtroUsuarioExterno($id_tercero);
    });
  }

  public function scopefiltroFecha($query, $fecha_ini, $fecha_fin) {
    $fecha_ini = Carbon::parse($fecha_ini)->format('Y-m-d H:i:s');
    $fecha_fin = Carbon::parse($fecha_fin)->format('Y-m-d H:i:s');
    return $query->whereBetween('fecha_hora_inicio_prueba', [$fecha_ini, $fecha_fin]);
  }

  public function scopeTipoConcepto($query, $id_concepto) {
    $query->where('concepto_tecnico_vehiculo',$id_concepto);
  }

  public function scopeFiltroLocalidad($query, $id_localidad) {
    $query->whereHas('visitaDetalle.visita', function($query) use($id_localidad){
      $query->filtroLocalidad($id_localidad);
    })->orWhereHas('tercero.sedePrincipal', function($query) use($id_localidad){
      $query->filtroLocalidad($id_localidad);
    });
  }

  public function scopeFiltroUpz($query, $id_upz) {
    $query->whereHas('visitaDetalle.visita', function($query) use($id_upz){
      $query->filtroUpz($id_upz);
    })->orWhereHas('tercero.sedePrincipal', function($query) use($id_upz){
      $query->filtroUpz($id_upz);
    });
  }

  public function scopeFiltroTipoCiclo($query, $tipo_ciclo) {
    $query->where('tipo_ciclo', $tipo_ciclo);
  }
  public function scopeFiltroTipoCicloMultiple($query, $tipo_ciclo) {
    $query->whereIn('tipo_ciclo', $tipo_ciclo);
  }
  public function scopeFiltroTipoMotor($query, $tipo_motor) {
    $query->where('tipo_motor', $tipo_motor);
  }

  public function scopeFiltroTipoCombustible($query, $tipo_combustible) {
    $query->whereIn('combustible', $tipo_combustible);
  }

  public function scopeTipoProveniencia($query, $tipo_proveniencia) {
    $query->where('proveniencia', $tipo_proveniencia);
  }
  public function scopeProvenienciaSda($query) {
    $query->where('proveniencia', 211)->orWhere('proveniencia', null);
  }

  public function scopeFiltroPuntoOperativo($query, $id_punto_operativo) {
    $query->whereHas('visitaDetalle.visita', function($query) use($id_punto_operativo){
      $query->filtroPuntoOperativo($id_punto_operativo);
    });
  }
  public function scopeFiltroSede($query, $id_sede) {
    $query->whereHas('visitaDetalle.visita', function($query) use($id_sede){
      $query->filtroSedeMultiple($id_sede);
    });
  }

  public function scopeOpcionalFiltroPlacas($query, $aPlacas){
    if (count($aPlacas) > 0) { $query->orWhereIn('placa', $aPlacas) ; }
  }

  public function scopeOpcionalFiltroPlacasProgramas($query, $aPlacas,$aProgramas){
    if (count($aPlacas) > 0) { 
      $query->orWhere(function($query) use($aPlacas,$aProgramas){ $query->whereIn('placa', $aPlacas)->whereIn('id_programa',$aProgramas ); });
    }
  }

  public function scopeFiltroAvenidas($query, $aAvenidas) {
    $query->whereHas('visitaDetalle.visita', function($query) use($aAvenidas){
      $query->filtroAvenidas($aAvenidas);
    });
  }
}
