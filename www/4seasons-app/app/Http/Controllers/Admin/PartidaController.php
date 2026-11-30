<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PartidaRequest;
use App\Models\Cuenta;
use App\Models\Partida;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PartidaController extends Controller
{
    public function index(): View
    {
        $partidas = Partida::with(['detalles.cuenta', 'usuario'])->orderBy('asiento')->orderBy('fecha')->get();

        return view('admin.contables.partidas.index', [
            'partidas' => $partidas,
            'totalCargos' => $partidas->sum('total_cargo'),
            'totalAbonos' => $partidas->sum('total_abono'),
        ]);
    }

    public function create(): View|RedirectResponse
    {
        $cuentas = Cuenta::orderBy('codigo')->get(['id', 'codigo', 'cuenta']);

        if ($cuentas->isEmpty()) {
            return redirect()->route('admin.cuentas.create')->with('status', 'Primero registra al menos una cuenta antes de crear partidas.');
        }

        return view('admin.contables.partidas.create', [
            'partida' => new Partida([
                'fecha' => now()->toDateString(),
                'asiento' => (int) Partida::max('asiento') + 1,
            ]),
            'cuentas' => $cuentas,
        ]);
    }

    public function store(PartidaRequest $request): RedirectResponse
    {
        $partida = DB::transaction(function () use ($request) {
            $partida = Partida::create([
                ...$request->safe()->except('detalles'),
                'usuario_id' => $request->user()->id,
            ]);

            $this->guardarDetalles($partida, $request->validated('detalles'));

            return $partida;
        });

        return redirect()->route('admin.partidas.index')->with('status', "Partida #{$partida->asiento} registrada correctamente.");
    }

    /**
     * Detalle de una partida: datos generales y sus movimientos.
     */
    public function show(Partida $partida): View
    {
        $partida->load(['detalles.cuenta', 'usuario']);

        return view('admin.contables.partidas.show', [
            'partida' => $partida,
        ]);
    }

    /**
     * Formulario para editar una partida con sus movimientos actuales.
     */
    public function edit(Partida $partida): View
    {
        $partida->load('detalles');

        return view('admin.contables.partidas.edit', [
            'partida' => $partida,
            'cuentas' => Cuenta::orderBy('codigo')->get(['id', 'codigo', 'cuenta']),
        ]);
    }

    /**
     * Actualiza los datos de la partida y reemplaza sus movimientos.
     * Se conserva el usuario que la registró originalmente.
     */
    public function update(PartidaRequest $request, Partida $partida): RedirectResponse
    {
        DB::transaction(function () use ($request, $partida) {
            $partida->update($request->safe()->except('detalles'));

            $partida->detalles()->delete();
            $this->guardarDetalles($partida, $request->validated('detalles'));
        });

        return redirect()->route('admin.partidas.show', $partida)->with('status', "Partida #{$partida->asiento} actualizada correctamente.");
    }

    public function destroy(Partida $partida): RedirectResponse
    {
        DB::transaction(function () use ($partida) {
            $partida->detalles()->delete();
            $partida->delete();
        });

        return redirect()->route('admin.partidas.index')->with('status', "Partida #{$partida->asiento} eliminada.");
    }

    private function guardarDetalles(Partida $partida, array $detalles): void
    {
        foreach ($detalles as $detalle) {
            $partida->detalles()->create([
                'cuenta_id' => $detalle['cuenta_id'],
                'cargo' => $detalle['cargo'] ?? 0,
                'abono' => $detalle['abono'] ?? 0,
            ]);
        }
    }
}
