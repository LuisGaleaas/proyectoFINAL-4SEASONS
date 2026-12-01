<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TipoCuenta;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CuentaRequest;
use App\Models\Cuenta;
use App\Services\ImportacionContableService;
use App\Services\ImportacionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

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

    /**
     * Importa (crea o actualiza) cuentas desde el formato Excel oficial o un CSV.
     */

    //Metodo para importar las cuentas desde formato excel o csv
    public function importar(Request $request, ImportacionContableService $importador): RedirectResponse
    {
        $request->validate(
            ['archivo' => ['required', 'file', 'mimes:csv,txt,xlsx', 'max:5120']],
            [
                'archivo.required' => 'Selecciona un archivo .xlsx o .csv.',
                'archivo.mimes' => 'El archivo debe ser Excel (.xlsx) o CSV (.csv).',
                'archivo.max' => 'El archivo no puede pesar más de 5 MB.',
            ],
            ['archivo' => 'archivo']
        );

        try {
            $resultado = $importador->importarCuentas($request->file('archivo'));
        } catch (ImportacionException $e) {
            return redirect()->route('admin.cuentas.index')->withErrors(['archivo' => $e->errores()]);
        } catch (Throwable $e) {
            report($e);

            return redirect()->route('admin.cuentas.index')->withErrors(['archivo' => 'No se pudo leer el archivo. Verifica que use el formato de catálogo de cuentas.']);
        }

        $partes = [];
        if ($resultado['creadas'] > 0) {
            $partes[] = $resultado['creadas'] . ($resultado['creadas'] === 1 ? ' cuenta nueva' : ' cuentas nuevas');
        }
        if ($resultado['actualizadas'] > 0) {
            $partes[] = $resultado['actualizadas'] . ($resultado['actualizadas'] === 1 ? ' cuenta actualizada' : ' cuentas actualizadas');
        }

        return redirect()->route('admin.cuentas.index')->with('status', 'Importación completada: ' . implode(' y ', $partes) . '.');
    }

    //Metodo para descargar el formato para importar las cuentas
    public function formato(string $formato): BinaryFileResponse|StreamedResponse
    {
        if ($formato === 'xlsx') {
            return response()->download(
                resource_path('plantillas/FormatoCatalogoCuentas.xlsx'),
                'FormatoCatalogoCuentas.xlsx',
                ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
            );
        }

        return response()->streamDownload(function () {
            $salida = fopen('php://output', 'w');
            fwrite($salida, "\xEF\xBB\xBF"); // BOM para que Excel lea las tildes
            fputcsv($salida, ImportacionContableService::ENCABEZADOS_FORMATO_CUENTAS, ',', '"', '');
            fclose($salida);
        }, 'FormatoCatalogoCuentas.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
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
