<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TipoCuenta;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CuentaRequest;
use App\Models\Cuenta;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CuentaController extends Controller
{
    public function index(Request $request): View
    {
        $buscar = trim((string) $request->query('buscar', ''));
        $tipo = TipoCuenta::tryFrom((string) $request->query('tipo', ''));

        $cuentas = Cuenta::withCount('detalles')->orderBy('codigo')->get();

        return view('admin.contables.cuentas.index', [
            'cuentas' => $cuentas,
            'buscar' => $buscar,
            'tipo' => $tipo,
        ]);
    }

    public function create(): View
    {
        return view('admin.contables.cuentas.create', [
            'cuenta' => new Cuenta(),
        ]);
    }

    public function store(CuentaRequest $request): RedirectResponse
    {
        Cuenta::create($request->validated());

        return redirect()->route('admin.cuentas.index')->with('status', 'Cuenta registrada correctamente.');
    }

    public function show(Cuenta $cuenta): View
    {
        // Movimientos de la cuenta en orden cronológico
        $movimientos = $cuenta->detalles()->join('partidas', 'partidas.id', '=', 'detalles_partidas.partida_id')->orderBy('partidas.fecha')->orderBy('partidas.asiento')
            ->select('detalles_partidas.*')->with('partida')->get();

        $debe = $movimientos->filter(fn ($m) => (float) $m->cargo > 0)->values();
        $haber = $movimientos->filter(fn ($m) => (float) $m->abono > 0)->values();

        $esDeudora = $cuenta->tiposaldo === 'Deudor';
        $saldoInicial = round((float) $cuenta->saldo, 2);
        $totalCargos = round((float) $debe->sum('cargo'), 2);
        $totalAbonos = round((float) $haber->sum('abono'), 2);

        $sumaDebe = round($totalCargos + ($esDeudora ? $saldoInicial : 0), 2);
        $sumaHaber = round($totalAbonos + ($esDeudora ? 0 : $saldoInicial), 2);

        $saldoFinal = $esDeudora ? round($saldoInicial + $totalCargos - $totalAbonos, 2) : round($saldoInicial + $totalAbonos - $totalCargos, 2);

        return view('admin.contables.cuentas.show', [
            'cuenta' => $cuenta,
            'debe' => $debe,
            'haber' => $haber,
            'esDeudora' => $esDeudora,
            'saldoInicial' => $saldoInicial,
            'totalCargos' => $totalCargos,
            'totalAbonos' => $totalAbonos,
            'sumaDebe' => $sumaDebe,
            'sumaHaber' => $sumaHaber,
            'saldoFinal' => $saldoFinal,
            'totalMovimientos' => $movimientos->count(),
        ]);
    }

    public function edit(Cuenta $cuenta): View
    {
        $cuenta->loadCount('detalles');

        return view('admin.contables.cuentas.edit', [
            'cuenta' => $cuenta,
        ]);
    }

    public function update(CuentaRequest $request, Cuenta $cuenta): RedirectResponse
    {
        $cuenta->update($request->validated());

        return redirect()->route('admin.cuentas.show', $cuenta)->with('status', "Cuenta {$cuenta->codigo} actualizada correctamente.");
    }

    public function destroy(Cuenta $cuenta): RedirectResponse
    {
        if ($cuenta->detalles()->exists()) {
            return redirect()->route('admin.cuentas.index')->with('error', "No se puede eliminar la cuenta {$cuenta->codigo}: tiene movimientos registrados en partidas.");
        }

        $cuenta->delete();

        return redirect()->route('admin.cuentas.index')->with('status', 'Cuenta eliminada.');
    }
}
