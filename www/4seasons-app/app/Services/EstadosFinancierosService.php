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

        // Identificar asientos de cierre (cuentan con movimiento en 6101 Pérdidas o Ganancias)
        // para que el Estado de Resultados y Balance General reflejen la balanza ajustada antes de cierre.
        $partidasCierreIds = DetallePartida::query()
            ->whereHas('cuenta', fn ($q) => $q->where('codigo', '6101'))
            ->pluck('partida_id')
            ->unique()
            ->all();

        //Movimientos ANTERIORES a fechaInicio (para determinar saldos de apertura del período)
        $movAnteriores = DetallePartida::query()
            ->selectRaw('cuenta_id, COALESCE(SUM(cargo), 0) as total_cargos, COALESCE(SUM(abono), 0) as total_abonos')
            ->whereHas('partida', fn ($q) => $q->whereDate('fecha', '<', $fechaIni))
            ->groupBy('cuenta_id')
            ->get()
            ->keyBy('cuenta_id');

        //Movimientos DENTRO del período [fechaInicio, fechaFin] antes de asientos de cierre
        $movPeriodo = DetallePartida::query()
            ->selectRaw('cuenta_id, COALESCE(SUM(cargo), 0) as total_cargos, COALESCE(SUM(abono), 0) as total_abonos')
            ->whereHas('partida', fn ($q) => $q->whereBetween('fecha', [$fechaIni, $fechaFin]))
            ->when(! empty($partidasCierreIds), fn ($q) => $q->whereNotIn('partida_id', $partidasCierreIds))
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

            // Reguladora: código con sufijo R, o cuenta de activo con saldo acreedor (depreciación/amortización acumulada)
            $esActivo = in_array($tipoEnum, [TipoCuenta::ActivoCorriente, TipoCuenta::ActivoNoCorriente], true);
            $esReguladora = str_ends_with(strtoupper($cuenta->codigo), 'R') || ($esActivo && ! $esDeudor);

            // Reguladoras de resultados (rebajas, devoluciones y descuentos) restan en su grupo:
            // Ventas es de naturaleza acreedora; Costos y Gastos son deudoras.
            $resta = ($tipoEnum === TipoCuenta::Ventas && $esDeudor)
                || (in_array($tipoEnum, [TipoCuenta::Costos, TipoCuenta::Gastos], true) && ! $esDeudor);
            if ($resta) {
                $saldoApertura = -$saldoApertura;
                $movimientoNetoPeriodo = -$movimientoNetoPeriodo;
                $saldoCierre = -$saldoCierre;
            }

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
                'con_actividad' => abs($saldoApertura) + $cargosPer + $abonosPer > 0.004,
            ];
        });

        // El catálogo trae cuentas sin saldo ni movimientos; no se muestran en los estados
        $conActividad = fn (Collection $grupo): Collection => $grupo->where('con_actividad', true)->values();

        //ESTADO DE RESULTADOS INTEGRAL (Movimientos del período [fechaIni, fechaFin])
        $ventas = $conActividad($saldosCuentas->where('tipocuenta', TipoCuenta::Ventas->value));
        $costos = $conActividad($saldosCuentas->where('tipocuenta', TipoCuenta::Costos->value));
        $gastos = $conActividad($saldosCuentas->where('tipocuenta', TipoCuenta::Gastos->value));

        $totalVentas = round($ventas->sum('movimiento_periodo'), 2);
        $totalCostos = round($costos->sum('movimiento_periodo'), 2);
        $utilidadBruta = round($totalVentas - $totalCostos, 2);
        $totalGastos = round($gastos->sum('movimiento_periodo'), 2);
        $utilidadAntesImpuestos = round($utilidadBruta - $totalGastos, 2);

        // Cálculo escalonado legal de El Salvador:
        // 1) Reserva Legal del 7.00% sobre utilidad antes de reserva e impuestos (Art. 123 C. Com.)
        // 2) Impuesto sobre la Renta sobre la renta imponible resultante (Art. 41 LISR)
        $tasaReservaLegal = 7.0;
        $reservaLegal = $utilidadAntesImpuestos > 0
            ? round($utilidadAntesImpuestos * ($tasaReservaLegal / 100.0), 2)
            : 0.00;
        $utilidadAntesIsr = round($utilidadAntesImpuestos - $reservaLegal, 2);

        $impuestoRenta = $utilidadAntesIsr > 0
            ? round($utilidadAntesIsr * ($tasaIsr / 100.0), 2)
            : 0.00;

        $resultadoPeriodo = round($utilidadAntesIsr - $impuestoRenta, 2);

        // Resultado acumulado de períodos anteriores a fechaIni (para cuadrar Balance si fechaIni > inicio histórico)
        $ventasAnt = $saldosCuentas->where('tipocuenta', TipoCuenta::Ventas->value)->sum('saldo_apertura');
        $costosAnt = $saldosCuentas->where('tipocuenta', TipoCuenta::Costos->value)->sum('saldo_apertura');
        $gastosAnt = $saldosCuentas->where('tipocuenta', TipoCuenta::Gastos->value)->sum('saldo_apertura');
        $utilidadAnt = round($ventasAnt - $costosAnt - $gastosAnt, 2);
        $reservaAnt = $utilidadAnt > 0 ? round($utilidadAnt * ($tasaReservaLegal / 100.0), 2) : 0.00;
        $utilidadAntesIsrAnt = round($utilidadAnt - $reservaAnt, 2);
        $isrAnt = $utilidadAntesIsrAnt > 0 ? round($utilidadAntesIsrAnt * ($tasaIsr / 100.0), 2) : 0.00;
        $resultadosAcumuladosAnteriores = round($utilidadAntesIsrAnt - $isrAnt, 2);

        // =========================================================================
        // 2. ESTADO DE CAMBIOS EN EL PATRIMONIO
        // =========================================================================
        $cuentasPatrimonio = $conActividad($saldosCuentas->where('tipocuenta', TipoCuenta::Patrimonio->value));
        $capitalApertura = round($cuentasPatrimonio->sum('saldo_apertura'), 2);
        $aportesPeriodo = round($cuentasPatrimonio->sum('movimiento_periodo'), 2);
        $reservaRegistradaPeriodo = round((float) ($saldosCuentas->firstWhere('codigo', '3102')['movimiento_periodo'] ?? 0), 2);
        $reservaLegalPorAplicar = round(max(0.0, $reservaLegal + $reservaAnt - $reservaRegistradaPeriodo), 2);
        $patrimonioFinal = round($capitalApertura + $resultadosAcumuladosAnteriores + $aportesPeriodo + $reservaLegalPorAplicar + $resultadoPeriodo, 2);

        //ESTADO DE SITUACIÓN FINANCIERA (BALANCE GENERAL AL CIERRE fechaFin)
        $activosCorrientes = $this->formatearGrupoBalance(
            $conActividad($saldosCuentas->where('tipocuenta', TipoCuenta::ActivoCorriente->value))
        );
        $activosNoCorrientes = $this->formatearGrupoBalance(
            $conActividad($saldosCuentas->where('tipocuenta', TipoCuenta::ActivoNoCorriente->value))
        );

        $totalActivoCorriente = round($activosCorrientes->sum('monto_balance'), 2);
        $totalActivoNoCorriente = round($activosNoCorrientes->sum('monto_balance'), 2);
        $totalActivo = round($totalActivoCorriente + $totalActivoNoCorriente, 2);

        $pasivosCorrientes = $this->formatearGrupoBalance(
            $conActividad($saldosCuentas->where('tipocuenta', TipoCuenta::PasivoCorriente->value))
        );
        $pasivosNoCorrientes = $this->formatearGrupoBalance(
            $conActividad($saldosCuentas->where('tipocuenta', TipoCuenta::PasivoNoCorriente->value))
        );

        //Calculo de ISR
        $isrRegistrado = (float) ($saldosCuentas->firstWhere('codigo', '2108')['saldo_final'] ?? 0);
        $isrPorPagar = round(max(0, $impuestoRenta + $isrAnt - $isrRegistrado), 2);
        if ($isrPorPagar > 0) {
            $pasivosCorrientes->push([
                'id' => null,
                'codigo' => '2108-E',
                'cuenta' => 'Impuesto sobre la Renta por pagar (estimado)',
                'tipocuenta' => TipoCuenta::PasivoCorriente->value,
                'tiposaldo' => 'Acreedor',
                'es_reguladora' => false,
                'saldo_apertura' => round($isrAnt, 2),
                'cargos_periodo' => 0.0,
                'abonos_periodo' => $impuestoRenta,
                'movimiento_periodo' => $impuestoRenta,
                'saldo_final' => $isrPorPagar,
                'con_actividad' => true,
                'monto_balance' => $isrPorPagar,
            ]);
        }

        $totalPasivoCorriente = round($pasivosCorrientes->sum('monto_balance'), 2);
        $totalPasivoNoCorriente = round($pasivosNoCorrientes->sum('monto_balance'), 2);
        $totalPasivo = round($totalPasivoCorriente + $totalPasivoNoCorriente, 2);

        $totalPasivoMasPatrimonio = round($totalPasivo + $patrimonioFinal, 2);
        $balanceCuadra = abs($totalActivo - $totalPasivoMasPatrimonio) < 0.01;

        //ESTADO DE FLUJOS DE EFECTIVO (Del período [fechaIni, fechaFin])
        // Efectivo y equivalentes: cuentas 1101xx (Caja General, Bancos)
        $esEfectivo = fn (?string $codigo): bool => $codigo !== null && str_starts_with($codigo, '1101');
        $cuentasEfectivo = $saldosCuentas->filter(fn (array $c) => $esEfectivo($c['codigo']));
        $efectivoInicial = (float) $cuentasEfectivo->sum('saldo_apertura');
        $efectivoFinal = (float) $cuentasEfectivo->sum('saldo_final');

        $partidasEfectivo = Partida::with(['detalles.cuenta'])
            ->whereBetween('fecha', [$fechaIni, $fechaFin])
            ->whereHas('detalles.cuenta', fn ($q) => $q->where('codigo', 'like', '1101%'))
            ->orderBy('fecha')
            ->orderBy('asiento')
            ->get();

        $cobrosClientes = 0.0;
        $pagosProveedoresGastos = 0.0;
        $flujoInversion = 0.0;
        $flujoFinanciamiento = 0.0;

        foreach ($partidasEfectivo as $partida) {
            $detsEfectivo = $partida->detalles->filter(fn ($d) => $esEfectivo($d->cuenta?->codigo));
            if ($detsEfectivo->isEmpty()) {
                continue;
            }

            $netoEfectivo = (float) $detsEfectivo->sum('cargo') - (float) $detsEfectivo->sum('abono');
            // Remesas entre caja y bancos: no cambian el efectivo total
            if (abs($netoEfectivo) < 0.005) {
                continue;
            }

            $contrapartidas = $partida->detalles->filter(fn ($d) => ! $esEfectivo($d->cuenta?->codigo));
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

        // Depreciación y amortización acumuladas (1202, 1204) e inventario (1103)
        $depreciacionPeriodo = round(
            (float) $saldosCuentas->whereIn('codigo', ['1202', '1204', '1201R'])->sum('movimiento_periodo'),
            2
        );

        $variacionInventario = round(
            (float) ($saldosCuentas->firstWhere('codigo', '1103')['movimiento_periodo'] ?? 0),
            2
        );

        // Otros activos corrientes (clientes, IVA, anticipos a cuenta...): sin efectivo ni inventario
        $variacionOtrosActivos = round(
            (float) $saldosCuentas
                ->where('tipocuenta', TipoCuenta::ActivoCorriente->value)
                ->filter(fn (array $c) => ! $esEfectivo($c['codigo']) && $c['codigo'] !== '1103')
                ->sum('movimiento_periodo'),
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
            'tasa_reserva_legal' => $tasaReservaLegal,
            'total_partidas' => Partida::whereBetween('fecha', [$fechaIni, $fechaFin])->count(),

            'resultados' => [
                'ventas' => $ventas,
                'total_ventas' => $totalVentas,
                'costos' => $costos,
                'total_costos' => $totalCostos,
                'utilidad_bruta' => $utilidadBruta,
                'gastos' => $gastos,
                'total_gastos' => $totalGastos,
                'utilidad_antes_impuestos' => $utilidadAntesImpuestos,
                'reserva_legal' => $reservaLegal,
                'utilidad_antes_isr' => $utilidadAntesIsr,
                'impuesto_renta' => $impuestoRenta,
                'resultado_periodo' => $resultadoPeriodo,
            ],

            'patrimonio' => [
                'cuentas' => $cuentasPatrimonio,
                'capital_inicial' => $capitalApertura,
                'resultados_anteriores' => $resultadosAcumuladosAnteriores,
                'aportes_adicionales' => $aportesPeriodo,
                'reserva_legal' => $reservaLegalPorAplicar,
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
                'reserva_legal' => $reservaLegalPorAplicar,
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
                    'variacion_otros_activos' => -$variacionOtrosActivos,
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