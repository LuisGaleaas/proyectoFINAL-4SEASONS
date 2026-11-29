<?php

namespace App\Services;

use App\Models\Cuenta;
use App\Models\DetallePartida;
use App\Models\Partida;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class EstadosFinancierosService
{
    /**
     * Genera los 4 Estados Financieros básicos a partir del catálogo de cuentas
     * y las partidas registradas hasta la fecha de corte indicada.
     */
    public function generar(?string $fechaCorte = null, float $tasaIsr = 30.0): array
    {
        $fechaLimite = $fechaCorte
            ? Carbon::parse($fechaCorte)->toDateString()
            : (Partida::max('fecha') ?? now()->toDateString());

        $cuentas = Cuenta::orderBy('codigo')->get();

        // Movimientos acumulados por cuenta hasta la fecha de corte
        $movimientos = DetallePartida::query()
            ->selectRaw('cuenta_id, COALESCE(SUM(cargo), 0) as total_cargos, COALESCE(SUM(abono), 0) as total_abonos')
            ->whereHas('partida', fn ($q) => $q->whereDate('fecha', '<=', $fechaLimite))
            ->groupBy('cuenta_id')
            ->get()
            ->keyBy('cuenta_id');

        // Calcular saldo final real por cuenta según su naturaleza (Deudor / Acreedor)
        $saldosCuentas = $cuentas->map(function (Cuenta $cuenta) use ($movimientos) {
            $mov = $movimientos->get($cuenta->id);
            $cargos = (float) ($mov->total_cargos ?? 0);
            $abonos = (float) ($mov->total_abonos ?? 0);
            $saldoInicial = (float) $cuenta->saldo;

            $tipoCuentaRaw = $cuenta->tipocuenta instanceof \BackedEnum
                ? (string) $cuenta->tipocuenta->value
                : (string) $cuenta->tipocuenta;

            $tipoNormalizado = strtolower(str_replace([' ', '_'], '', $tipoCuentaRaw));
            $esReguladora = str_ends_with(strtoupper($cuenta->codigo), 'R');

            if ($cuenta->tiposaldo === 'Deudor') {
                $saldoFinal = round($saldoInicial + $cargos - $abonos, 2);
            } else {
                $saldoFinal = round($saldoInicial + $abonos - $cargos, 2);
            }

            return [
                'id' => $cuenta->id,
                'codigo' => $cuenta->codigo,
                'cuenta' => $cuenta->cuenta,
                'tipocuenta' => $tipoNormalizado,
                'tiposaldo' => $cuenta->tiposaldo,
                'es_reguladora' => $esReguladora,
                'saldo_inicial' => round($saldoInicial, 2),
                'cargos' => round($cargos, 2),
                'abonos' => round($abonos, 2),
                'saldo_final' => $saldoFinal,
            ];
        });

        // =========================================================================
        // 1. ESTADO DE RESULTADOS INTEGRAL
        // =========================================================================
        $ingresos = $saldosCuentas->where('tipocuenta', 'ingresos')->values();
        $costos = $saldosCuentas->where('tipocuenta', 'costos')->values();
        $gastos = $saldosCuentas->where('tipocuenta', 'gastos')->values();

        $totalIngresos = round($ingresos->sum('saldo_final'), 2);
        $totalCostos = round($costos->sum('saldo_final'), 2);
        $utilidadBruta = round($totalIngresos - $totalCostos, 2);
        $totalGastos = round($gastos->sum('saldo_final'), 2);
        $utilidadAntesImpuestos = round($utilidadBruta - $totalGastos, 2);

        $impuestoRenta = $utilidadAntesImpuestos > 0
            ? round($utilidadAntesImpuestos * ($tasaIsr / 100.0), 2)
            : 0.00;

        $resultadoPeriodo = round($utilidadAntesImpuestos - $impuestoRenta, 2);

        // =========================================================================
        // 2. ESTADO DE CAMBIOS EN EL PATRIMONIO
        // =========================================================================
        $cuentasPatrimonio = $saldosCuentas->where('tipocuenta', 'patrimonio')->values();
        $capitalInicial = round($cuentasPatrimonio->sum('saldo_inicial'), 2);
        $aportesAdicionales = round($cuentasPatrimonio->sum('abonos') - $cuentasPatrimonio->sum('cargos'), 2);
        $patrimonioFinal = round($capitalInicial + $aportesAdicionales + $resultadoPeriodo, 2);

        // =========================================================================
        // 3. ESTADO DE SITUACIÓN FINANCIERA (BALANCE GENERAL)
        // =========================================================================
        $activosCorrientes = $this->formatearGrupoBalance(
            $saldosCuentas->where('tipocuenta', 'activocorriente')
        );
        $activosNoCorrientes = $this->formatearGrupoBalance(
            $saldosCuentas->where('tipocuenta', 'activonocorriente')
        );

        $totalActivoCorriente = round($activosCorrientes->sum('monto_balance'), 2);
        $totalActivoNoCorriente = round($activosNoCorrientes->sum('monto_balance'), 2);
        $totalActivo = round($totalActivoCorriente + $totalActivoNoCorriente, 2);

        $pasivosCorrientes = $this->formatearGrupoBalance(
            $saldosCuentas->where('tipocuenta', 'pasivocorriente')
        );
        $pasivosNoCorrientes = $this->formatearGrupoBalance(
            $saldosCuentas->where('tipocuenta', 'pasivonocorriente')
        );

        $totalPasivoCorriente = round($pasivosCorrientes->sum('monto_balance'), 2);
        $totalPasivoNoCorriente = round($pasivosNoCorrientes->sum('monto_balance'), 2);
        $totalPasivo = round($totalPasivoCorriente + $totalPasivoNoCorriente, 2);

        $totalPasivoMasPatrimonio = round($totalPasivo + $patrimonioFinal, 2);
        $balanceCuadra = abs($totalActivo - $totalPasivoMasPatrimonio) < 0.01;

        // =========================================================================
        // 4. ESTADO DE FLUJOS DE EFECTIVO (MÉTODO DIRECTO E INDIRECTO)
        // =========================================================================
        $cuentaEfectivo = $saldosCuentas->firstWhere('codigo', '1101');
        $efectivoInicial = (float) ($cuentaEfectivo['saldo_inicial'] ?? 0);
        $efectivoFinal = (float) ($cuentaEfectivo['saldo_final'] ?? 0);

        // Partidas que tocaron efectivo (1101)
        $partidasEfectivo = Partida::with(['detalles.cuenta'])
            ->whereDate('fecha', '<=', $fechaLimite)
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

            // Clasificar según la contrapartida principal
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

        // Conciliación Método Indirecto (Partidas virtuales sin salida de efectivo y cambios en capital de trabajo)
        $depreciacionPeriodo = round(
            (float) ($saldosCuentas->firstWhere('codigo', '1201R')['abonos'] ?? 0)
            - (float) ($saldosCuentas->firstWhere('codigo', '1201R')['cargos'] ?? 0),
            2
        );

        $variacionInventario = round(
            (float) ($saldosCuentas->firstWhere('codigo', '1104')['saldo_final'] ?? 0)
            - (float) ($saldosCuentas->firstWhere('codigo', '1104')['saldo_inicial'] ?? 0),
            2
        );

        $variacionPasivoOperativo = round(
            $pasivosCorrientes->sum('saldo_final') - $pasivosCorrientes->sum('saldo_inicial'),
            2
        );

        return [
            'fecha_corte' => $fechaLimite,
            'tasa_isr' => $tasaIsr,
            'total_partidas' => Partida::whereDate('fecha', '<=', $fechaLimite)->count(),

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
                'capital_inicial' => $capitalInicial,
                'aportes_adicionales' => $aportesAdicionales,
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
                    'variacion_inventario' => -$variacionInventario, // Disminución de inventario suma efectivo
                    'variacion_pasivo_corriente' => $variacionPasivoOperativo,
                ],
            ],
        ];
    }

    private function formatearGrupoBalance(Collection $cuentas): Collection
    {
        return $cuentas->map(function (array $item) {
            // Cuentas reguladoras (ej. 1201R Depreciación Acumulada) restan dentro del grupo
            $montoBalance = $item['es_reguladora']
                ? -abs($item['saldo_final'])
                : $item['saldo_final'];

            $item['monto_balance'] = round($montoBalance, 2);

            return $item;
        })->values();
    }
}