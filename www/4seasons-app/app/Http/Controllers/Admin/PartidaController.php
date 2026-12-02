<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PartidaRequest;
use App\Models\Cuenta;
use App\Models\Empresa;
use App\Models\Partida;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PartidaController extends Controller
{
    //Campos que no pertenecen a la clase de partidas
    private const CAMPOS_NO_PARTIDA = ['detalles', 'documento', 'eliminar_documento'];

    //Cantidad de partidas que se muestran por pagina en el registro
    private const PARTIDAS_POR_PAGINA = 15;


    public function index(Request $request): View|RedirectResponse
    {
        //Validación y aplicación de los filtros del registro
        $filtro = $this->filtrosDelRegistro($request);

        //Obteniendo los datos de la partidas según el filtro en orden descendente
        $partidas = $filtro['consulta']
            ->orderByDesc('asiento')->orderByDesc('fecha')
            ->paginate(self::PARTIDAS_POR_PAGINA)
            ->withQueryString();

        // Página fuera de rango (por ejemplo, tras eliminar partidas): se redirige a la última
        if ($partidas->isEmpty() && $partidas->total() > 0) {
            return redirect()->to($partidas->url($partidas->lastPage()));
        }

        //Retorno de vista a mostrar y datos a enviar
        return view('admin.contables.partidas.index', [
            'partidas' => $partidas,
            'asiento' => $filtro['asiento'],
            'fechaInicio' => $filtro['fechaInicio'],
            'fechaFin' => $filtro['fechaFin'],
            'hayFiltroAsiento' => $filtro['hayFiltroAsiento'],
            'hayFiltroFechas' => $filtro['hayFiltroFechas'],
            'erroresFiltro' => $filtro['errores'],
        ]);
    }

    //Vista del libro diario lista para imprimir o guardar como PDF,
    //con las partidas que deja ver el filtro del registro
    public function libroDiario(Request $request): View
    {
        //Validación y aplicación de los mismos filtros del registro
        $filtro = $this->filtrosDelRegistro($request);

        //El libro diario va de la fecha más antigua a la más reciente
        $partidas = $filtro['consulta']
            ->orderBy('fecha')->orderBy('asiento')
            ->get();

        //Retorno de vista a mostrar y datos a enviar
        return view('admin.contables.partidas.libro-diario', [
            'partidas' => $partidas,
            'empresa' => Empresa::first(),
            'totalCargos' => round((float) $partidas->sum(fn ($p) => (float) $p->total_cargo), 2),
            'totalAbonos' => round((float) $partidas->sum(fn ($p) => (float) $p->total_abono), 2),
            'textoFiltro' => $this->etiquetaFiltro($filtro),
        ]);
    }

    //Metodo que valida y aplica los filtros del registro (asiento y rango de fechas).
    //Lo usan el listado y el libro diario, para que ambos muestren las mismas partidas
    private function filtrosDelRegistro(Request $request): array
    {
        //Validación de campos de filtrado de las partidas
        $validador = Validator::make($request->query(), [
            'asiento' => ['nullable', 'integer', 'min:1'],
            'fecha_inicio' => ['nullable', 'date_format:Y-m-d'],
            'fecha_fin' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:fecha_inicio'],
        ], [
            'asiento.integer' => 'El número de asiento debe ser un número entero.',
            'asiento.min' => 'El número de asiento debe ser mayor o igual a 1.',
            'asiento.max' => 'El número de asiento es demasiado grande.',
            'fecha_inicio.date_format' => 'La fecha de inicio no es válida.',
            'fecha_fin.date_format' => 'La fecha de fin no es válida.',
            'fecha_fin.after_or_equal' => 'La fecha de fin debe ser igual o posterior a la fecha de inicio.',
        ]);

        //Validación de los datos ingresados por el usuario
        $asiento = is_string($request->query('asiento')) ? trim($request->query('asiento')) : '';
        $fechaInicio = is_string($request->query('fecha_inicio')) ? trim($request->query('fecha_inicio')) : '';
        $fechaFin = is_string($request->query('fecha_fin')) ? trim($request->query('fecha_fin')) : '';
        $filtroValido = ! $validador->fails();

        //Consulta con los filtros aplicados, sin ordenar ni paginar todavía
        $consulta = Partida::with(['detalles.cuenta', 'usuario'])
            ->when($filtroValido && $asiento !== '', fn ($q) => $q->where('asiento', (int) $asiento))
            ->when($filtroValido && $fechaInicio !== '', fn ($q) => $q->whereDate('fecha', '>=', $fechaInicio))
            ->when($filtroValido && $fechaFin !== '', fn ($q) => $q->whereDate('fecha', '<=', $fechaFin));

        return [
            'consulta' => $consulta,
            'asiento' => $asiento,
            'fechaInicio' => $fechaInicio,
            'fechaFin' => $fechaFin,
            'hayFiltroAsiento' => $filtroValido && $asiento !== '',
            'hayFiltroFechas' => $filtroValido && ($fechaInicio !== '' || $fechaFin !== ''),
            'errores' => $validador->errors(),
        ];
    }

    //Metodo que describe en una frase el filtro aplicado, para el encabezado del libro
    private function etiquetaFiltro(array $filtro): string
    {
        $partes = [];

        if ($filtro['hayFiltroAsiento']) {
            $partes[] = 'asiento #' . (int) $filtro['asiento'];
        }

        if ($filtro['hayFiltroFechas']) {
            $inicio = $filtro['fechaInicio'];
            $fin = $filtro['fechaFin'];

            $partes[] = match (true) {
                $inicio !== '' && $fin !== '' => 'del ' . $this->fecha($inicio) . ' al ' . $this->fecha($fin),
                $inicio !== '' => 'desde el ' . $this->fecha($inicio),
                default => 'hasta el ' . $this->fecha($fin),
            };
        }

        return $partes === []
            ? 'Todas las partidas registradas'
            : 'Filtro aplicado: ' . implode(', ', $partes);
    }

    //Metodo para mostrar una fecha en formato dd/mm/aaaa
    private function fecha(string $fecha): string
    {
        return Carbon::parse($fecha)->format('d/m/Y');
    }

    public function create(): View|RedirectResponse
    {
        //Obteniendo los datos de las cuentas contables
        $cuentas = Cuenta::orderBy('codigo')->get(['id', 'codigo', 'cuenta']);

        //Validando si existen cuentas contables
        if ($cuentas->isEmpty()) {
            return redirect()->route('admin.cuentas.create')->with('status', 'Primero registra al menos una cuenta antes de crear partidas.');
        }
        
        //Retorno de vista a mostrar y datos a enviar a la vista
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
        //Insertando los datos enviados por el fomulario
        $partida = DB::transaction(function () use ($request) {

            //Almacenando los datos de la tabla partida
            $partida = Partida::create([
                //Almacena los datos del formurio a excepción de los campos que no son de la partida
                ...$request->safe()->except(self::CAMPOS_NO_PARTIDA),
                //Malcenando el usuario que registró la partida
                'usuario_id' => $request->user()->id,
            ]);

            //Capturando los detalles de la partida
            $this->guardarDetalles($partida, $request->validated('detalles'));


            //Validando y almacenando el documento de evidencia
            if ($request->hasFile('documento')) {
                $partida->evidenciaDocumentoSave($request->file('documento'));
            }


            return $partida;
        });

        return redirect()->route('admin.partidas.index')->with('status', "Partida #{$partida->asiento} registrada correctamente.");
    }

    //Metodo para mostar las vista de detalle de la partida
    public function show(Partida $partida): View
    {
        $partida->load(['detalles.cuenta', 'usuario']);

        return view('admin.contables.partidas.show', [
            'partida' => $partida,
        ]);
    }

    //Metodo para enviar a la vista de editar partidas con los datos de las partida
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

    //Metodo para eliminar una partida del registro
    public function destroy(Partida $partida): RedirectResponse
    {
        DB::transaction(function () use ($partida) {
            $partida->detalles()->delete();
            $partida->delete();
        });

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

    //Metodo para guardar los detalles de la partida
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
