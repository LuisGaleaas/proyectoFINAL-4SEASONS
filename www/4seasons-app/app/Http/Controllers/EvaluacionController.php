<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\AlternativaInversion;
use App\Models\Empresa;
use App\Services\CalculoFinancieroService;
use Illuminate\View\View;

class EvaluacionController extends Controller
{
    public function __construct(
        private readonly CalculoFinancieroService $calculos
    ) {}

    /**
     * Portada institucional del sistema.
     */
    public function inicio(): View
    {
        return view('inicio');
    }

    /**
     * Tablero principal de evaluación financiera, comparativa multi-alternativa y memoria de cálculo.
     */
    public function dashboard(): View
    {
        if (auth()->check() && !auth()->user()->role->puedeVerEvaluacion()) {
            abort(403, 'Acceso denegado: tu perfil no tiene permiso en Ingeniería Económica.');
        }

        $alternativas = AlternativaInversion::with([
            'empresa:id,nombre,giro,tasa_impuesto',
            'evidencias:id,alternativa_id,tipo,descripcion,archivo',
            'costos:id,alternativa_id,concepto,monto_anual,fuente_evidencia_id,fuente_nota',
            'fuentesDatos:id,alternativa_id,dato,fuente_evidencia_id,fuente_nota',
            'varianzasAnuales:id,alternativa_id,anio,varianza_ingreso_pct,varianza_costo_pct',
        ])->orderBy('id')->get();

        $empresa = Empresa::select(['id', 'nombre', 'giro', 'tasa_impuesto'])->first();
        $tasaIsrGlobal = $empresa ? (float) $empresa->tasa_impuesto : 30.0;

        // Detectar si existen alternativas con vidas útiles diferentes para aplicar Ecuación (9.6)
        $vidas = $alternativas->pluck('vida_util_anios')->map(fn ($v) => max(1, (int) $v));
        $horizonteComunT = $vidas->isNotEmpty() ? (int) $vidas->min() : null;
        $vidasDiferentes = $alternativas->count() >= 2 && $vidas->min() !== $vidas->max();
        $modoFlujosNetosGlobal = $alternativas->contains(fn (AlternativaInversion $a) => (float) $a->ingreso_anual > 0.0);

        $resultados = [];
        $mejorOpcion = null;
        $mejorAlternativaId = null;
        $mejorPuntaje = $modoFlujosNetosGlobal ? -INF : INF;

        foreach ($alternativas as $alt) {
            $tasaIsr = $alt->empresa ? (float) $alt->empresa->tasa_impuesto : $tasaIsrGlobal;
            $evidenciasPorId = $alt->evidencias->keyBy('id');
            foreach ($alt->costos as $costo) {
                $costo->setRelation('fuenteEvidencia', $costo->fuente_evidencia_id ? $evidenciasPorId->get($costo->fuente_evidencia_id) : null);
            }
            foreach ($alt->fuentesDatos as $fuente) {
                $fuente->setRelation('fuenteEvidencia', $fuente->fuente_evidencia_id ? $evidenciasPorId->get($fuente->fuente_evidencia_id) : null);
            }

            $inversionInicial = (float) $alt->inversion_inicial;
            $costoOperativoAnual = (float) $alt->costo_operativo_anual;
            $ingresoAnual = (float) $alt->ingreso_anual;
            $valorSalvamento = (float) $alt->valor_salvamento;
            $tasaTmar = (float) $alt->tasa_tmar;
            $vidaUtilAnios = max(1, (int) $alt->vida_util_anios);
            $esFlujosNetos = $ingresoAnual > 0.0;

            $varianzas = $this->calculos->normalizarVarianzas($alt->varianzasAnuales, $vidaUtilAnios);
            $factores = $this->calculos->factoresEquivalencia($tasaTmar, $vidaUtilAnios);

            // 1. Dos métodos de depreciación (Línea Recta y Suma de Dígitos)
            $deprecLr = $inversionInicial > 0.0
                ? $this->calculos->depreciacionLineaRecta($inversionInicial, $valorSalvamento, $vidaUtilAnios)
                : [];

            $deprecSda = $inversionInicial > 0.0
                ? $this->calculos->depreciacionSumaDigitos($inversionInicial, $valorSalvamento, $vidaUtilAnios)
                : [];

            $deprecSdaPorAnio = collect($deprecSda)->keyBy('anio');

            // 2. Tabla Proforma FNE Después de Impuestos (precisión completa sin redondeo intermedio)
            $proforma = $this->calculos->construirTablaProforma(
                $ingresoAnual,
                $costoOperativoAnual,
                $inversionInicial,
                $valorSalvamento,
                $vidaUtilAnios,
                $tasaTmar,
                $tasaIsr,
                $varianzas,
                'LR',
                $deprecLr
            );

            $flujosFedi = $this->calculos->flujoDespuesDeImpuestos(
                $ingresoAnual,
                $costoOperativoAnual,
                $inversionInicial,
                $valorSalvamento,
                $vidaUtilAnios,
                $tasaIsr,
                $varianzas,
                $deprecLr,
                'LR'
            );

            // 3. Indicadores principales en su horizonte propio n (Ecuaciones 9.1 a 9.5)
            $caue = $this->calculos->calcularCaue(
                $inversionInicial,
                $costoOperativoAnual,
                $valorSalvamento,
                $tasaTmar,
                $vidaUtilAnios,
                $varianzas,
                $ingresoAnual,
                $tasaIsr,
                'LR',
                $deprecLr
            );

            $vpn = $this->calculos->calcularVpn($flujosFedi, $tasaTmar);
            $tir = $this->calculos->calcularTir($flujosFedi);
            $bc = $this->calculos->calcularBeneficioCosto(
                $inversionInicial,
                $ingresoAnual,
                $costoOperativoAnual,
                $valorSalvamento,
                $tasaTmar,
                $vidaUtilAnios,
                $varianzas,
                $tasaIsr,
                'LR',
                $deprecLr
            );

            // 4. Diagrama de flujo de efectivo consistente con FNE después de impuestos
            $flujoCaja = $this->calculos->flujosNetosTimeline(
                $ingresoAnual,
                $costoOperativoAnual,
                $inversionInicial,
                $valorSalvamento,
                $vidaUtilAnios,
                $varianzas,
                $tasaIsr,
                'LR',
                $deprecLr
            );

            // 5. Análisis de sensibilidad (±X% configurado, por defecto 10%)
            $porcentajeSensibilidad = (float) ($alt->porcentaje_sensibilidad ?? 10.0);
            $sensibilidad = $this->calculos->analizarSensibilidad(
                $inversionInicial,
                $ingresoAnual,
                $costoOperativoAnual,
                $valorSalvamento,
                $tasaTmar,
                $vidaUtilAnios,
                $tasaIsr,
                $porcentajeSensibilidad,
                $varianzas,
                'LR'
            );

            // 6. Evaluación comparativa en horizonte común T = min(n_k) aplicando Ecuación (9.6)
            $truncadoAplicado = $vidasDiferentes && $horizonteComunT !== null && $vidaUtilAnios > $horizonteComunT;
            $horizonteEval = $truncadoAplicado ? $horizonteComunT : $vidaUtilAnios;
            $vsComparableExacto = $truncadoAplicado
                ? $this->calculos->valorSalvamentoTruncado($inversionInicial, $valorSalvamento, $vidaUtilAnios, $horizonteEval)
                : $valorSalvamento;

            if ($truncadoAplicado) {
                $varianzasComp = array_slice($varianzas, 0, $horizonteEval, true);
                $deprecComp = array_slice($deprecLr, 0, $horizonteEval);

                $flujosComp = $this->calculos->flujoDespuesDeImpuestos(
                    $ingresoAnual,
                    $costoOperativoAnual,
                    $inversionInicial,
                    $vsComparableExacto,
                    $horizonteEval,
                    $tasaIsr,
                    $varianzasComp,
                    $deprecComp,
                    'LR'
                );
                $vpnCompExacto = $this->calculos->calcularVpnSinRedondear($flujosComp, $tasaTmar);
                $vpnComp = round($vpnCompExacto, 2);
                $tirComp = $this->calculos->calcularTir($flujosComp);
                $bcComp = $this->calculos->calcularBeneficioCosto(
                    $inversionInicial,
                    $ingresoAnual,
                    $costoOperativoAnual,
                    $vsComparableExacto,
                    $tasaTmar,
                    $horizonteEval,
                    $varianzasComp,
                    $tasaIsr,
                    'LR',
                    $deprecComp
                );
                $caueComp = $this->calculos->calcularCaue(
                    $inversionInicial,
                    $costoOperativoAnual,
                    $vsComparableExacto,
                    $tasaTmar,
                    $horizonteEval,
                    $varianzasComp,
                    $ingresoAnual,
                    $tasaIsr,
                    'LR',
                    $deprecComp
                );
                $factoresComp = $this->calculos->factoresEquivalencia($tasaTmar, $horizonteEval);
                $baueNetoComp = round($vpnCompExacto * $factoresComp['ap'], 2);
            } else {
                $vpnCompExacto = $proforma['vpn_exacto'];
                $vpnComp = $vpn;
                $tirComp = $tir;
                $bcComp = $bc;
                $caueComp = $caue;
                $baueNetoComp = round($vpnCompExacto * $factores['ap'], 2);
            }

            // Selección de alternativa recomendada según modo de flujos (Ecuación 9.4)
            if ($modoFlujosNetosGlobal) {
                // Modo Flujos Netos: MAYOR BAUE/CAUE con BAUE > 0 y VPN > 0
                if ($baueNetoComp > 0.0 && $vpnComp > 0.0 && $baueNetoComp > $mejorPuntaje) {
                    $mejorPuntaje = $baueNetoComp;
                    $mejorOpcion = $alt->nombre;
                    $mejorAlternativaId = $alt->id;
                }
            } else {
                // Modo Solo Costos: MENOR CAUE de desembolso anual
                if ($caueComp > 0.0 && $caueComp < $mejorPuntaje) {
                    $mejorPuntaje = $caueComp;
                    $mejorOpcion = $alt->nombre;
                    $mejorAlternativaId = $alt->id;
                }
            }

            $resultados[] = [
                'objeto' => $alt,
                'es_flujos_netos' => $esFlujosNetos,
                'caue' => $caue,
                'vpn' => $vpn,
                'tir' => $tir !== null ? $tir : 'N/A',
                'bc' => $bc,
                'factores' => $factores,
                'proforma' => $proforma,
                'depreciacion' => $deprecLr,
                'depreciacion_sda_por_anio' => $deprecSdaPorAnio,
                'flujo_caja' => $flujoCaja,
                'varianzas' => $varianzas,
                'sensibilidad' => $sensibilidad,
                'comparativa' => [
                    'horizonte_eval' => $horizonteEval,
                    'truncado' => $truncadoAplicado,
                    'vs_aplicado' => round($vsComparableExacto, 2),
                    'caue' => $modoFlujosNetosGlobal ? $baueNetoComp : $caueComp,
                    'vpn' => $vpnComp,
                    'tir' => $tirComp !== null ? $tirComp : 'N/A',
                    'bc' => $bcComp,
                ],
                'evidencias' => $alt->evidencias,
            ];
        }

        $criterioTexto = $modoFlujosNetosGlobal
            ? 'mayor Beneficio Anual Uniforme Equivalente (BAUE) con VPN positivo'
            : 'menor Costo Anual Uniforme Equivalente (CAUE)';

        if ($vidasDiferentes && $horizonteComunT !== null) {
            $criterioTexto .= " bajo horizonte común T = {$horizonteComunT} años (Ec. 9.6)";
        }

        return view('dashboard', [
            'empresa' => $empresa,
            'resultados' => $resultados,
            'mejor_opcion' => $mejorOpcion,
            'mejor_alternativa_id' => $mejorAlternativaId,
            'modo_flujos_netos_global' => $modoFlujosNetosGlobal,
            'vidas_diferentes' => $vidasDiferentes,
            'horizonte_comun' => $horizonteComunT,
            'criterio_recomendacion' => $criterioTexto,
        ]);
    }

    /**
     * Módulo interactivo de Análisis de Retiro / Reemplazo (Defensor vs. Retador) y Vida Económica.
     */
    public function reemplazo(): View
    {
        if (auth()->check() && !auth()->user()->role->puedeVerEvaluacion()) {
            abort(403, 'Acceso denegado: tu perfil no tiene permiso en Ingeniería Económica.');
        }

        $empresa = Empresa::select(['id', 'nombre', 'giro', 'tasa_impuesto'])->first();
        $alternativas = AlternativaInversion::orderBy('id')->get([
            'id',
            'nombre',
            'descripcion',
            'inversion_inicial',
            'costo_operativo_anual',
            'ingreso_anual',
            'vida_util_anios',
            'valor_salvamento',
            'tasa_tmar',
        ]);

        // Precargar Defensor (Alternativa 1 oficial: Envíos C807 solo lectura)
        $altDefensor = $alternativas->first(fn (AlternativaInversion $a) => (float) $a->inversion_inicial <= 0.0);
        $defensorInicial = $altDefensor
            ? [
                'alternativa_id' => $altDefensor->id,
                'nombre' => $altDefensor->nombre,
                'modo' => 'DIRECTO',
                'p' => (float) $altDefensor->inversion_inicial,
                'vs' => (float) $altDefensor->valor_salvamento,
                'n' => max(1, (int) $altDefensor->vida_util_anios),
                'cao' => (float) $altDefensor->costo_operativo_anual,
                'ingresos' => (float) $altDefensor->ingreso_anual,
            ]
            : [
                'alternativa_id' => null,
                'nombre' => 'Situación Actual — Envíos C807 (Defensor)',
                'modo' => 'DIRECTO',
                'p' => 0.0,
                'vs' => 0.0,
                'n' => 6,
                'cao' => 840.00,
                'ingresos' => 840.00,
            ];

        // Precargar Retador (primera alternativa con inversión > 0, o la primera registrada, o escenario motocicleta propia)
        $altRetador = $alternativas->first(fn (AlternativaInversion $a) => (float) $a->inversion_inicial > 0.0)
            ?? $alternativas->first();

        $retadorInicial = $altRetador
            ? [
                'alternativa_id' => $altRetador->id,
                'nombre' => $altRetador->nombre,
                'p' => (float) $altRetador->inversion_inicial,
                'vs' => (float) $altRetador->valor_salvamento,
                'n' => max(1, (int) $altRetador->vida_util_anios),
                'cao' => (float) $altRetador->costo_operativo_anual,
                'ingresos' => (float) $altRetador->ingreso_anual,
                'tmar' => (float) $altRetador->tasa_tmar,
            ]
            : [
                'alternativa_id' => null,
                'nombre' => 'Adquisición de motocicleta propia (Retador)',
                'p' => 2200.00,
                'vs' => 500.00,
                'n' => 5,
                'cao' => 1380.00,
                'ingresos' => 0.0,
                'tmar' => 12.00,
            ];

        $tmarInicial = (float) ($retadorInicial['tmar'] ?? 12.00);
        $comparacionInicial = $this->calculos->evaluarReemplazoDefensorRetador(
            $defensorInicial,
            $retadorInicial,
            $tmarInicial
        );

        // Construir serie inicial de deterioro para la Calculadora de Vida Económica (k = 1..8)
        $pVidaInicial = $retadorInicial['p'] > 0.0 ? $retadorInicial['p'] : 2200.00;
        $caoBaseVida = $retadorInicial['cao'] > 0.0 ? $retadorInicial['cao'] : 650.00;
        $horizonteVidaN = max(6, min(12, ((int) $retadorInicial['n']) + 3));
        $proyeccionVidaInicial = [];

        for ($k = 1; $k <= $horizonteVidaN; $k++) {
            // Caída progresiva del valor comercial (~22% anual) e incremento acelerado de mantenimiento
            $vsK = round($pVidaInicial * (0.78 ** $k), 2);
            $caoK = round($caoBaseVida * (1.0 + 0.12 * (($k - 1) ** 1.35)), 2);
            $proyeccionVidaInicial[$k] = [
                'anio' => $k,
                'vs' => $vsK,
                'cao' => $caoK,
            ];
        }

        $vidaEconomicaInicial = $this->calculos->calcularVidaEconomica(
            $pVidaInicial,
            $tmarInicial,
            $proyeccionVidaInicial
        );

        return view('reemplazo', [
            'empresa' => $empresa,
            'alternativas' => $alternativas,
            'defensor_inicial' => $defensorInicial,
            'retador_inicial' => $retadorInicial,
            'comparacion_inicial' => $comparacionInicial,
            'vida_economica_inicial' => $vidaEconomicaInicial,
            'horizonte_vida_inicial' => $horizonteVidaN,
            'cao_base_vida_inicial' => $caoBaseVida,
        ]);
    }
}