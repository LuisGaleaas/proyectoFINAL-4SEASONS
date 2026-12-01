<?php

namespace App\Services;

use App\Enums\TipoCuenta;
use App\Models\Cuenta;
use App\Models\DetallePartida;
use App\Models\Partida;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class LibroMayorService
{
    /**
     * Genera los folios del Libro Mayor por cuenta con saldo de apertura,
     * movimientos cronológicos con saldo corrido y totales del período.
     */
    public function generar(?int $cuentaId = null, ?string $fechaInicio = null, ?string $fechaCorte = null, bool $soloConActividad = false): array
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

        $todasCuentas = Cuenta::orderBy('codigo')->get();
        $cuentasFiltradas = $cuentaId
            ? $todasCuentas->where('id', $cuentaId)->values()
            : $todasCuentas;

        $idsCuentas = $cuentasFiltradas->pluck('id');

        // 1. Movimientos anteriores a fechaIni (para calcular el saldo de apertura real del período)
        $movAnteriores = DetallePartida::query()
            ->selectRaw('cuenta_id, COALESCE(SUM(cargo), 0) as total_cargos, COALESCE(SUM(abono), 0) as total_abonos')
            ->whereIn('cuenta_id', $idsCuentas)
            ->whereHas('partida', fn ($q) => $q->whereDate('fecha', '<', $fechaIni))
            ->groupBy('cuenta_id')
            ->get()
            ->keyBy('cuenta_id');

        // 2. Detalles dentro del rango [fechaIni, fechaFin] ordenados cronológicamente
        $detallesPeriodo = DetallePartida::query()
            ->select('detalles_partidas.*')
            ->join('partidas', 'partidas.id', '=', 'detalles_partidas.partida_id')
            ->with('partida')
            ->whereIn('detalles_partidas.cuenta_id', $idsCuentas)
            ->whereBetween('partidas.fecha', [$fechaIni, $fechaFin])
            ->orderBy('partidas.fecha')
            ->orderBy('partidas.asiento')
            ->orderBy('detalles_partidas.id')
            ->get()
            ->groupBy('cuenta_id');

        $folios = $cuentasFiltradas->map(function (Cuenta $cuenta) use ($movAnteriores, $detallesPeriodo) {
            $ant = $movAnteriores->get($cuenta->id);
            $cargosAnt = (float) ($ant->total_cargos ?? 0);
            $abonosAnt = (float) ($ant->total_abonos ?? 0);

            $saldoCatalogo = (float) $cuenta->saldo;
            $esDeudor = $cuenta->tiposaldo === 'Deudor';

            // Saldo al inicio del período seleccionado
            $saldoApertura = $esDeudor
                ? round($saldoCatalogo + $cargosAnt - $abonosAnt, 2)
                : round($saldoCatalogo + $abonosAnt - $cargosAnt, 2);

            $saldoCorrido = $saldoApertura;
            $totalCargos = 0.0;
            $totalAbonos = 0.0;

            $movimientos = ($detallesPeriodo->get($cuenta->id) ?? collect())->map(function (DetallePartida $det) use ($esDeudor, &$saldoCorrido, &$totalCargos, &$totalAbonos) {
                $cargo = round((float) $det->cargo, 2);
                $abono = round((float) $det->abono, 2);

                $totalCargos = round($totalCargos + $cargo, 2);
                $totalAbonos = round($totalAbonos + $abono, 2);

                $saldoCorrido = $esDeudor
                    ? round($saldoCorrido + $cargo - $abono, 2)
                    : round($saldoCorrido + $abono - $cargo, 2);

                return [
                    'id' => $det->id,
                    'fecha' => Carbon::parse($det->partida->fecha)->format('d/m/Y'),
                    'fecha_iso' => Carbon::parse($det->partida->fecha)->toDateString(),
                    'asiento' => $det->partida->asiento,
                    'tipodocumento' => $det->partida->tipodocumento instanceof \BackedEnum
                        ? $det->partida->tipodocumento->value
                        : (string) $det->partida->tipodocumento,
                    'numerodocumento' => $det->partida->numerodocumento,
                    'concepto' => $det->partida->concepto,
                    'cargo' => $cargo,
                    'abono' => $abono,
                    'saldo_corrido' => $saldoCorrido,
                ];
            })->values();

            $tipoEnum = $cuenta->tipocuenta instanceof TipoCuenta
                ? $cuenta->tipocuenta
                : TipoCuenta::from((string) $cuenta->tipocuenta);

            return [
                'id' => $cuenta->id,
                'codigo' => $cuenta->codigo,
                'cuenta' => $cuenta->cuenta,
                'tipocuenta' => $tipoEnum->value,
                'tiposaldo' => $cuenta->tiposaldo,
                'es_reguladora' => str_ends_with(strtoupper($cuenta->codigo), 'R'),
                'saldo_apertura' => $saldoApertura,
                'movimientos' => $movimientos,
                'total_cargos' => $totalCargos,
                'total_abonos' => $totalAbonos,
                'saldo_final' => $saldoCorrido,
                'tiene_actividad' => $movimientos->isNotEmpty() || abs($saldoApertura) >= 0.01,
            ];
        });

        if ($soloConActividad && !$cuentaId) {
            $folios = $folios->filter(fn (array $f) => $f['tiene_actividad'])->values();
        }

        $totalCargosGlobal = round($folios->sum('total_cargos'), 2);
        $totalAbonosGlobal = round($folios->sum('total_abonos'), 2);

        return [
            'fecha_inicio' => $fechaIni,
            'fecha_corte' => $fechaFin,
            'cuenta_id' => $cuentaId,
            'solo_con_actividad' => $soloConActividad,
            'cuentas_catalogo' => $todasCuentas,
            'folios' => $folios,
            'total_folios' => $folios->count(),
            'total_movimientos' => $folios->sum(fn ($f) => $f['movimientos']->count()),
            'total_cargos' => $totalCargosGlobal,
            'total_abonos' => $totalAbonosGlobal,
            'cuadra_mayor' => abs($totalCargosGlobal - $totalAbonosGlobal) < 0.01,
        ];
    }
}