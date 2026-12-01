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
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class CuentaController extends Controller
{
    /** Zona horaria de la empresa, usada para saber cuál es el mes en curso. */
    private const ZONA_HORARIA_LOCAL = 'America/El_Salvador';

    /** Cantidad de cuentas que se muestran por página en el catálogo. */
    private const CUENTAS_POR_PAGINA = 15;

    public function index(Request $request): View|RedirectResponse
    {
        $buscar = trim((string) $request->query('buscar', ''));
        $tipo = TipoCuenta::tryFrom((string) $request->query('tipo', ''));

        $catalogo = Cuenta::withCount('detalles')->orderBy('codigo')->get();

        // La búsqueda por nombre ignora mayúsculas y tildes; como el catálogo es pequeño se filtra en memoria
        $normalizar = fn (string $texto): string => Str::lower(trim(Str::ascii($texto)));
        $textoBuscado = $normalizar($buscar);

        $filtradas = $catalogo->filter(
            fn (Cuenta $cuenta) => ($textoBuscado === '' || str_contains($normalizar($cuenta->cuenta), $textoBuscado))
                && (! $tipo || $cuenta->tipocuenta === $tipo)
        )->values();

        $pagina = max(1, Paginator::resolveCurrentPage());
        $cuentas = (new LengthAwarePaginator(
            $filtradas->forPage($pagina, self::CUENTAS_POR_PAGINA)->values(),
            $filtradas->count(),
            self::CUENTAS_POR_PAGINA,
            $pagina,
            ['path' => Paginator::resolveCurrentPath()]
        ))->withQueryString();

        // Página fuera de rango (por ejemplo, tras eliminar cuentas): se redirige a la última
        if ($cuentas->isEmpty() && $cuentas->total() > 0) {
            return redirect()->to($cuentas->url($cuentas->lastPage()));
        }

        return view('admin.contables.cuentas.index', [
            'cuentas' => $cuentas,
            'totalCatalogo' => $catalogo->count(),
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
            fwrite($salida, "\xEF\xBB\xBF");
            fputcsv($salida, ImportacionContableService::ENCABEZADOS_FORMATO_CUENTAS, ',', '"', '');
            fclose($salida);
        }, 'FormatoCatalogoCuentas.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function show(Request $request, Cuenta $cuenta): View
    {
        // Mes en curso según la hora de El Salvado
        $hoy = now(self::ZONA_HORARIA_LOCAL);
        $inicioMesActual = $hoy->copy()->startOfMonth()->toDateString();
        $finMesActual = $hoy->copy()->endOfMonth()->toDateString();

        // Sin fechas en la URL se muestra el mes actual
        $usarMesActual = ! $request->query->has('fecha_inicio') && ! $request->query->has('fecha_fin');

        $fechaInicio = $usarMesActual ? $inicioMesActual
            : (is_string($request->query('fecha_inicio')) ? trim($request->query('fecha_inicio')) : '');
        $fechaFin = $usarMesActual ? $finMesActual
            : (is_string($request->query('fecha_fin')) ? trim($request->query('fecha_fin')) : '');

        // Filtro por rango de fechas (mismas reglas que el registro de partidas)
        $validador = Validator::make([
            'fecha_inicio' => $fechaInicio !== '' ? $fechaInicio : null,
            'fecha_fin' => $fechaFin !== '' ? $fechaFin : null,
        ], [
            'fecha_inicio' => ['nullable', 'date_format:Y-m-d'],
            'fecha_fin' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:fecha_inicio'],
        ], [
            'fecha_inicio.date_format' => 'La fecha de inicio no es válida.',
            'fecha_fin.date_format' => 'La fecha de fin no es válida.',
            'fecha_fin.after_or_equal' => 'La fecha de fin debe ser igual o posterior a la fecha de inicio.',
        ]);

        $filtroValido = ! $validador->fails();
        $filtrarInicio = $filtroValido && $fechaInicio !== '';
        $filtrarFin = $filtroValido && $fechaFin !== '';

        $esDeudora = $cuenta->tiposaldo === 'Deudor';
        $saldoInicial = round((float) $cuenta->saldo, 2);

        // Movimientos anteriores al rango: se acumulan en el saldo de apertura del período
        $cargosAnteriores = 0.0;
        $abonosAnteriores = 0.0;
        if ($filtrarInicio) {
            $anteriores = $cuenta->detalles()->join('partidas', 'partidas.id', '=', 'detalles_partidas.partida_id')
                ->whereDate('partidas.fecha', '<', $fechaInicio)
                ->selectRaw('COALESCE(SUM(detalles_partidas.cargo), 0) AS cargos, COALESCE(SUM(detalles_partidas.abono), 0) AS abonos')
                ->first();
            $cargosAnteriores = round((float) $anteriores->cargos, 2);
            $abonosAnteriores = round((float) $anteriores->abonos, 2);
        }

        // Saldo al inicio del período según la naturaleza (negativo = contrario a su naturaleza)
        $saldoApertura = $esDeudora
            ? round($saldoInicial + $cargosAnteriores - $abonosAnteriores, 2)
            : round($saldoInicial + $abonosAnteriores - $cargosAnteriores, 2);

        // Movimientos de la cuenta dentro del rango, en orden cronológico
        $movimientos = $cuenta->detalles()->join('partidas', 'partidas.id', '=', 'detalles_partidas.partida_id')
            ->when($filtrarInicio, fn ($q) => $q->whereDate('partidas.fecha', '>=', $fechaInicio))
            ->when($filtrarFin, fn ($q) => $q->whereDate('partidas.fecha', '<=', $fechaFin))
            ->orderBy('partidas.fecha')->orderBy('partidas.asiento')
            ->select('detalles_partidas.*')->with('partida')->get();

        $debe = $movimientos->filter(fn ($m) => (float) $m->cargo > 0)->values();
        $haber = $movimientos->filter(fn ($m) => (float) $m->abono > 0)->values();

        $totalCargos = round((float) $debe->sum('cargo'), 2);
        $totalAbonos = round((float) $haber->sum('abono'), 2);

        // El saldo de apertura va del lado de su naturaleza; si es contrario, del lado opuesto
        $aperturaEnDebe = $saldoApertura >= 0 ? $esDeudora : ! $esDeudora;
        $montoApertura = abs($saldoApertura);

        $sumaDebe = round($totalCargos + ($aperturaEnDebe ? $montoApertura : 0), 2);
        $sumaHaber = round($totalAbonos + ($aperturaEnDebe ? 0 : $montoApertura), 2);

        $saldoFinal = $esDeudora
            ? round($saldoApertura + $totalCargos - $totalAbonos, 2)
            : round($saldoApertura + $totalAbonos - $totalCargos, 2);

        return view('admin.contables.cuentas.show', [
            'cuenta' => $cuenta,
            'debe' => $debe,
            'haber' => $haber,
            'esDeudora' => $esDeudora,
            'saldoInicial' => $saldoInicial,
            'saldoApertura' => $saldoApertura,
            'aperturaEnDebe' => $aperturaEnDebe,
            'totalCargos' => $totalCargos,
            'totalAbonos' => $totalAbonos,
            'sumaDebe' => $sumaDebe,
            'sumaHaber' => $sumaHaber,
            'saldoFinal' => $saldoFinal,
            'movimientosPeriodo' => $movimientos->count(),
            // Total sin filtro: decide si la cuenta se puede eliminar
            'totalMovimientos' => $cuenta->detalles()->count(),
            'fechaInicio' => $fechaInicio,
            'fechaFin' => $fechaFin,
            'hayFiltroFechas' => $filtrarInicio || $filtrarFin,
            'esMesActual' => $filtroValido && $fechaInicio === $inicioMesActual && $fechaFin === $finMesActual,
            'erroresFiltro' => $validador->errors(),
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
