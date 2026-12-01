<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PartidaRequest;
use App\Models\Cuenta;
use App\Models\Partida;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PartidaController extends Controller
{
    private const CAMPOS_NO_PARTIDA = ['detalles', 'documento', 'eliminar_documento'];

    public function index(Request $request): View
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
                ...$request->safe()->except(self::CAMPOS_NO_PARTIDA),
                'usuario_id' => $request->user()->id,
            ]);

            $this->guardarDetalles($partida, $request->validated('detalles'));

            if ($request->hasFile('documento')) {
                $partida->evidenciaDocumentoSave($request->file('documento'));
            }

            return $partida;
        });

        return redirect()->route('admin.partidas.index')->with('status', "Partida #{$partida->asiento} registrada correctamente.");
    }

    public function show(Partida $partida): View
    {
        $partida->load(['detalles.cuenta', 'usuario']);

        return view('admin.contables.partidas.show', [
            'partida' => $partida,
        ]);
    }

    public function edit(Partida $partida): View
    {
        $partida->load('detalles');

        return view('admin.contables.partidas.edit', [
            'partida' => $partida,
            'cuentas' => Cuenta::orderBy('codigo')->get(['id', 'codigo', 'cuenta']),
        ]);
    }
    public function update(PartidaRequest $request, Partida $partida): RedirectResponse
    {
        DB::transaction(function () use ($request, $partida) {
            $partida->update($request->safe()->except(self::CAMPOS_NO_PARTIDA));

            $partida->detalles()->delete();
            $this->guardarDetalles($partida, $request->validated('detalles'));

            if ($request->hasFile('documento')) {
                $partida->evidenciaDocumentoSave($request->file('documento'));
            } elseif ($request->boolean('eliminar_documento')) {
                $partida->evidenciaDocumentoEliminar();
            } elseif ($partida->wasChanged('numerodocumento')) {
                $partida->evidenciaDocumentoReubicar();
            }
        });

        return redirect()->route('admin.partidas.show', $partida)->with('status', "Partida #{$partida->asiento} actualizada correctamente.");
    }

    public function destroy(Partida $partida): RedirectResponse
    {
        DB::transaction(function () use ($partida) {
            $partida->detalles()->delete();
            $partida->delete();
        });

        // El archivo se borra solo cuando la partida ya se eliminó de la base de datos.
        $partida->evidenciaDocumentoEliminar(limpiarColumnas: false);

        return redirect()->route('admin.partidas.index')->with('status', "Partida #{$partida->asiento} eliminada.");
    }

    //Metodo para mostrar o descargar la copia de documento de respaldo
    public function documento(Request $request, Partida $partida): StreamedResponse
    {
        $disco = Storage::disk(Partida::DISCO_DOCUMENTOS);

        abort_unless($partida->tiene_documento && $disco->exists($partida->documento_archivo), 404);

        return $disco->response(
            $partida->documento_archivo,
            $partida->documento_nombre_original ?: basename($partida->documento_archivo),
            [
                'Content-Type' => $partida->documento_mime ?: 'application/octet-stream',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-cache',
            ],
            $request->boolean('descargar') ? 'attachment' : 'inline'
        );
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
