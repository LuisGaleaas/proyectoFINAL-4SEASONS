<?php

namespace App\Services;

use App\Enums\TipoCuenta;
use App\Models\Cuenta;
use App\Models\DetallePartida;
use App\Models\Partida;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class EstadosFinancierosService
{
    /**
     * Genera los 4 Estados Financieros básicos para el rango [fechaInicio, fechaCorte].
     * - Resultados, Patrimonio y Flujos evalúan los movimientos del período [fechaInicio, fechaCorte].
     * - Balance General muestra la posición acumulada al cierre de fechaCorte.
     */
    public function generar(?string $fechaInicio = null, ?string $fechaCorte = null, float $tasaIsr = 30.0): array
    {
        $fechaFin = $fechaCorte
            ? Carbon::parse($fechaCorte)->toDateString()
            : (Partida::max('fecha') ?? now()->toDateString());

        $fechaIni = $fechaInicio
            ? Carbon::parse($fechaInicio)->toDateString()
            : (Partida::min('fecha') ?? Carbon::parse($fechaFin)->startOfMonth()->toDateString());

        if ($fechaIni > $fechaFin) {
            [$fechaIni, $fechaFin] = [$fechaFin, $fechaIni];
        }

        $cuentas = Cuenta::orderBy('codigo')->get();

        // 1. Movimientos ANTERIORES a fechaInicio (para determinar saldos de apertura del período)
        $movAnteriores = DetallePartida::query()
            ->selectRaw('cuenta_id, COALESCE(SUM(cargo), 0) as total_cargos, COALESCE(SUM(abono), 0) as total_abonos')
            ->whereHas('partida', fn ($q) => $q->whereDate('fecha', '<', $fechaIni))
            ->groupBy('cuenta_id')
            ->get()
            ->keyBy('cuenta_id');

        // 2. Movimientos DENTRO del período [fechaInicio, fechaFin]
        $movPeriodo = DetallePartida::query()
            ->selectRaw('cuenta_id, COALESCE(SUM(cargo), 0) as total_cargos, COALESCE(SUM(abono), 0) as total_abonos')
            ->whereHas('partida', fn ($q) => $q->whereBetween('fecha', [$fechaIni, $fechaFin]))
            ->groupBy('cuenta_id')
            ->get()
            ->keyBy('cuenta_id');

        $saldosCuentas = $cuentas->map(function (Cuenta $cuenta) use ($movAnteriores, $movPeriodo) {
            $ant = $movAnteriores->get($cuenta->id);
            $per = $movPeriodo->get($cuenta->id);

            $cargosAnt = (float) ($ant->total_cargos ?? 0);
            $abonosAnt = (float) ($ant->total_abonos ?? 0);

            $cargosPer = (float) ($per->total_cargos ?? 0);
            $abonosPer = (float) ($per->total_abonos ?? 0);

            $saldoCatalogo = (float) $cuenta->saldo;
            $esDeudor = $cuenta->tiposaldo === 'Deudor';

            // Saldo al inicio del rango seleccionado
            $saldoApertura = $esDeudor
                ? round($saldoCatalogo + $cargosAnt - $abonosAnt, 2)
                : round($saldoCatalogo + $abonosAnt - $cargosAnt, 2);

            // Movimiento neto exclusivamente del rango [fechaInicio, fechaFin]
            $movimientoNetoPeriodo = $esDeudor
                ? round($cargosPer - $abonosPer, 2)
                : round($abonosPer - $cargosPer, 2);

            // Saldo acumulado al cierre (fechaFin)
            $saldoCierre = round($saldoApertura + $movimientoNetoPeriodo, 2);

            $tipoEnum = $cuenta->tipocuenta instanceof TipoCuenta
                ? $cuenta->tipocuenta
                : TipoCuenta::from((string) $cuenta->tipocuenta);

            $esReguladora = str_ends_with(strtoupper($cuenta->codigo), 'R');

            return [
                'id' => $cuenta->id,
                'codigo' => $cuenta->codigo,
                'cuenta' => $cuenta->cuenta,
                'tipocuenta' => $tipoEnum->value,
                'tiposaldo' => $cuenta->tiposaldo,
                'es_reguladora' => $esReguladora,
                'saldo_apertura' => $saldoApertura,
                'cargos_periodo' => round($cargosPer, 2),
                'abonos_periodo' => round($abonosPer, 2),
                'movimiento_periodo' => $movimientoNetoPeriodo,
                'saldo_final' => $saldoCierre,
            ];
        });

        // =========================================================================
        // 1. ESTADO DE RESULTADOS INTEGRAL (Movimientos del período [fechaIni, fechaFin])
        // =========================================================================
        $ingresos = $saldosCuentas->where('tipocuenta', TipoCuenta::Ingresos->value)->values();
        $costos = $saldosCuentas->where('tipocuenta', TipoCuenta::Costos->value)->values();
        $gastos = $saldosCuentas->where('tipocuenta', TipoCuenta::Gastos->value)->values();

        $totalIngresos = round($ingresos->sum('movimiento_periodo'), 2);
        $totalCostos = round($costos->sum('movimiento_periodo'), 2);
        $utilidadBruta = round($totalIngresos - $totalCostos, 2);
        $totalGastos = round($gastos->sum('movimiento_periodo'), 2);
        $utilidadAntesImpuestos = round($utilidadBruta - $totalGastos, 2);

        $impuestoRenta = $utilidadAntesImpuestos > 0
            ? round($utilidadAntesImpuestos * ($tasaIsr / 100.0), 2)
            : 0.00;

        $resultadoPeriodo = round($utilidadAntesImpuestos - $impuestoRenta, 2);

        // Resultado acumulado de períodos anteriores a fechaIni (para cuadrar Balance si fechaIni > inicio histórico)
        $ingresosAnt = $saldosCuentas->where('tipocuenta', TipoCuenta::Ingresos->value)->sum('saldo_apertura');
        $costosAnt = $saldosCuentas->where('tipocuenta', TipoCuenta::Costos->value)->sum('saldo_apertura');
        $gastosAnt = $saldosCuentas->where('tipocuenta', TipoCuenta::Gastos->value)->sum('saldo_apertura');
        $utilidadAnt = round($ingresosAnt - $costosAnt - $gastosAnt, 2);
        $isrAnt = $utilidadAnt > 0 ? round($utilidadAnt * ($tasaIsr / 100.0), 2) : 0.00;
        $resultadosAcumuladosAnteriores = round($utilidadAnt - $isrAnt, 2);

        // =========================================================================
        // 2. ESTADO DE CAMBIOS EN EL PATRIMONIO
        // =========================================================================
        $cuentasPatrimonio = $saldosCuentas->where('tipocuenta', TipoCuenta::Patrimonio->value)->values();
        $capitalApertura = round($cuentasPatrimonio->sum('saldo_apertura'), 2);
        $aportesPeriodo = round($cuentasPatrimonio->sum('movimiento_periodo'), 2);
        $patrimonioFinal = round($capitalApertura + $resultadosAcumuladosAnteriores + $aportesPeriodo + $resultadoPeriodo, 2);

        // =========================================================================
        // 3. ESTADO DE SITUACIÓN FINANCIERA (BALANCE GENERAL AL CIERRE fechaFin)
        // =========================================================================
        $activosCorrientes = $this->formatearGrupoBalance(
            $saldosCuentas->where('tipocuenta', TipoCuenta::ActivoCorriente->value)
        );
        $activosNoCorrientes = $this->formatearGrupoBalance(
            $saldosCuentas->where('tipocuenta', TipoCuenta::ActivoNoCorriente->value)
        );

        $totalActivoCorriente = round($activosCorrientes->sum('monto_balance'), 2);
        $totalActivoNoCorriente = round($activosNoCorrientes->sum('monto_balance'), 2);
        $totalActivo = round($totalActivoCorriente + $totalActivoNoCorriente, 2);

        $pasivosCorrientes = $this->formatearGrupoBalance(
            $saldosCuentas->where('tipocuenta', TipoCuenta::PasivoCorriente->value)
        );
        $pasivosNoCorrientes = $this->formatearGrupoBalance(
            $saldosCuentas->where('tipocuenta', TipoCuenta::PasivoNoCorriente->value)
        );

        $totalPasivoCorriente = round($pasivosCorrientes->sum('monto_balance'), 2);
        $totalPasivoNoCorriente = round($pasivosNoCorrientes->sum('monto_balance'), 2);
        $totalPasivo = round($totalPasivoCorriente + $totalPasivoNoCorriente, 2);

        $totalPasivoMasPatrimonio = round($totalPasivo + $patrimonioFinal, 2);
        $balanceCuadra = abs($totalActivo - $totalPasivoMasPatrimonio) < 0.01;

        // =========================================================================
        // 4. ESTADO DE FLUJOS DE EFECTIVO (Del período [fechaIni, fechaFin])
        // =========================================================================
        $cuentaEfectivo = $saldosCuentas->firstWhere('codigo', '1101');
        $efectivoInicial = (float) ($cuentaEfectivo['saldo_apertura'] ?? 0);
        $efectivoFinal = (float) ($cuentaEfectivo['saldo_final'] ?? 0);

        $partidasEfectivo = Partida::with(['detalles.cuenta'])
            ->whereBetween('fecha', [$fechaIni, $fechaFin])
            ->whereHas('detalles.cuenta', fn ($q) => $q->where('codigo', '1101'))
            ->orderBy('fecha')
            ->orderBy('asiento')
            ->get();

        $cobrosClientes = 0.0;
        $pagosProveedoresGastos = 0.0;
        $flujoInversion = 0.0;
        $flujoFinanciamiento = 0.0;

        foreach ($partidasEfectivo as $partida) {
            $detEfectivo = $partida->detalles->first(fn ($d) => $d->cuenta?->codigo === '1101');
            if (!$detEfectivo) {
                continue;
            }

            $netoEfectivo = (float) $detEfectivo->cargo - (float) $detEfectivo->abono;
            $contrapartidas = $partida->detalles->filter(fn ($d) => $d->cuenta?->codigo !== '1101');
            $codigosContra = $contrapartidas->pluck('cuenta.codigo')->filter();

            $esInversion = $codigosContra->contains(fn ($c) => str_starts_with($c, '12'));
            $esFinanciamiento = $codigosContra->contains(fn ($c) => str_starts_with($c, '3') || str_starts_with($c, '22'));

            if ($esInversion) {
                $flujoInversion += $netoEfectivo;
            } elseif ($esFinanciamiento) {
                $flujoFinanciamiento += $netoEfectivo;
            } elseif ($netoEfectivo >= 0) {
                $cobrosClientes += $netoEfectivo;
            } else {
                $pagosProveedoresGastos += $netoEfectivo;
            }
        }

        $flujoNetoOperacion = round($cobrosClientes + $pagosProveedoresGastos, 2);
        $flujoInversion = round($flujoInversion, 2);
        $flujoFinanciamiento = round($flujoFinanciamiento, 2);
        $variacionNetaEfectivo = round($flujoNetoOperacion + $flujoInversion + $flujoFinanciamiento, 2);

        $depreciacionPeriodo = round(
            (float) ($saldosCuentas->firstWhere('codigo', '1201R')['movimiento_periodo'] ?? 0),
            2
        );

        $variacionInventario = round(
            (float) ($saldosCuentas->firstWhere('codigo', '1104')['movimiento_periodo'] ?? 0),
            2
        );

        $variacionPasivoOperativo = round(
            $pasivosCorrientes->sum('movimiento_periodo'),
            2
        );

        return [
            'fecha_inicio' => $fechaIni,
            'fecha_corte' => $fechaFin,
            'tasa_isr' => $tasaIsr,
            'total_partidas' => Partida::whereBetween('fecha', [$fechaIni, $fechaFin])->count(),

            'resultados' => [
                'ingresos' => $ingresos,
                'total_ingresos' => $totalIngresos,
                'costos' => $costos,
                'total_costos' => $totalCostos,
                'utilidad_bruta' => $utilidadBruta,
                'gastos' => $gastos,
                'total_gastos' => $totalGastos,
                'utilidad_antes_impuestos' => $utilidadAntesImpuestos,
                'impuesto_renta' => $impuestoRenta,
                'resultado_periodo' => $resultadoPeriodo,
            ],

            'patrimonio' => [
                'cuentas' => $cuentasPatrimonio,
                'capital_inicial' => $capitalApertura,
                'resultados_anteriores' => $resultadosAcumuladosAnteriores,
                'aportes_adicionales' => $aportesPeriodo,
                'resultado_periodo' => $resultadoPeriodo,
                'patrimonio_final' => $patrimonioFinal,
            ],

            'balance' => [
                'activos_corrientes' => $activosCorrientes,
                'total_activo_corriente' => $totalActivoCorriente,
                'activos_no_corrientes' => $activosNoCorrientes,
                'total_activo_no_corriente' => $totalActivoNoCorriente,
                'total_activo' => $totalActivo,
                'pasivos_corrientes' => $pasivosCorrientes,
                'total_pasivo_corriente' => $totalPasivoCorriente,
                'pasivos_no_corrientes' => $pasivosNoCorrientes,
                'total_pasivo_no_corriente' => $totalPasivoNoCorriente,
                'total_pasivo' => $totalPasivo,
                'resultados_anteriores' => $resultadosAcumuladosAnteriores,
                'patrimonio_final' => $patrimonioFinal,
                'total_pasivo_patrimonio' => $totalPasivoMasPatrimonio,
                'cuadra' => $balanceCuadra,
            ],

            'flujos' => [
                'efectivo_inicial' => round($efectivoInicial, 2),
                'cobros_clientes' => round($cobrosClientes, 2),
                'pagos_operativos' => round($pagosProveedoresGastos, 2),
                'flujo_operacion' => $flujoNetoOperacion,
                'flujo_inversion' => $flujoInversion,
                'flujo_financiamiento' => $flujoFinanciamiento,
                'variacion_neta' => $variacionNetaEfectivo,
                'efectivo_final' => round($efectivoFinal, 2),
                'indirecto' => [
                    'resultado_periodo' => $resultadoPeriodo,
                    'depreciacion' => $depreciacionPeriodo,
                    'variacion_inventario' => -$variacionInventario,
                    'variacion_pasivo_corriente' => $variacionPasivoOperativo,
                ],
            ],
        ];
    }

    private function formatearGrupoBalance(Collection $cuentas): Collection
    {
        return $cuentas->map(function (array $item) {
            $montoBalance = $item['es_reguladora']
                ? -abs($item['saldo_final'])
                : $item['saldo_final'];

            $item['monto_balance'] = round($montoBalance, 2);

            return $item;
        })->values();
    }
}