@extends('layouts.app')

@section('title', '4Seasons | Registro de partidas')

@section('content')
    @php
        $puedeEditar = auth()->check() && in_array(auth()->user()->role->value, ['admin', 'contador']);

        $fmt = fn (string $f) => \Illuminate\Support\Carbon::parse($f)->format('d/m/Y');
        $textoRango = match (true) {
            ! $hayFiltroFechas => '',
            $fechaInicio !== '' && $fechaFin !== '' => 'del ' . $fmt($fechaInicio) . ' al ' . $fmt($fechaFin),
            $fechaInicio !== '' => 'desde el ' . $fmt($fechaInicio),
            default => 'hasta el ' . $fmt($fechaFin),
        };
        $rangoValido = $erroresFiltro->isEmpty();

        $hayFiltro = $hayFiltroAsiento || $hayFiltroFechas;

        // El libro diario se abre con el mismo filtro que se ve en pantalla.
        $rutaDiario = request()->routeIs('admin.*') ? 'admin.partidas.libro-diario' : 'public.partidas.libro-diario';
        $urlDiario = route($rutaDiario, request()->except('page') + ['imprimir' => 1]);
        $textoFiltro = trim(($hayFiltroAsiento ? 'con el asiento #' . (int) $asiento : '') . ' ' . $textoRango);
    @endphp

    <div class="mx-auto max-w-6xl px-4 pt-6 pb-24 sm:px-6 lg:px-8">

        <div class="mt-4 flex flex-wrap items-end justify-between gap-x-8 gap-y-5 border-b border-linea pb-8">
            <div class="min-w-0 max-w-2xl">
                <h1 class="text-3xl leading-tight font-semibold tracking-[-0.02em] text-azul sm:text-4xl">
                    Registro de partidas
                </h1>
                <p class="mt-2 text-[15px] leading-relaxed text-tinta-suave">
                    Asientos contables de 4Seasons con sus cargos y abonos por cuenta.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($partidas->total() > 0)
                    <a href="{{ $urlDiario }}" target="_blank" rel="noopener" class="btn btn-secundario">
                        <x-icono nombre="imprimir" class="size-5" />
                        Libro diario (PDF)
                    </a>
                @endif

                @if ($puedeEditar)
                    <a href="{{ route('admin.partidas.create') }}" class="btn btn-primario">
                        <x-icono nombre="mas" class="size-5" />
                        Nueva partida
                    </a>
                @endif
            </div>
        </div>

        @if (session('status'))
            <div role="status" class="aviso mt-6 bg-exito-100 font-medium text-exito">
                <x-icono nombre="check" class="mt-0.5 size-5" />
                <p>{{ session('status') }}</p>
            </div>
        @endif

        <form method="GET" action="{{ url()->current() }}" aria-labelledby="titulo-filtro-fechas"
              class="mt-8 rounded-marca-lg border border-linea bg-blanco p-5 sm:p-6">
            <h2 id="titulo-filtro-fechas" class="text-base font-semibold text-azul">Filtrar partidas</h2>
            <p class="mt-1 text-sm text-tinta-suave">Busca por número de asiento, por rango de fechas o combina ambos. Puedes indicar solo una de las dos fechas para un rango abierto.</p>

            <div class="mt-4 flex flex-wrap items-end gap-3">
                <div class="w-full sm:w-40">
                    <label for="filtro_asiento" class="etiqueta">Número de asiento</label>
                    <input type="number" id="filtro_asiento" name="asiento" min="1" step="1" inputmode="numeric"
                           value="{{ $asiento }}"
                           placeholder="Ej. 12"
                           @if ($erroresFiltro->has('asiento')) aria-invalid="true" aria-describedby="filtro-fechas-error" @endif
                           class="campo tabular-nums" />
                </div>

                <div class="w-full sm:w-48">
                    <label for="fecha_inicio" class="etiqueta">Desde</label>
                    <input type="date" id="fecha_inicio" name="fecha_inicio"
                           value="{{ $fechaInicio }}"
                           @if ($rangoValido && $fechaFin !== '') max="{{ $fechaFin }}" @endif
                           @if ($erroresFiltro->has('fecha_inicio')) aria-invalid="true" aria-describedby="filtro-fechas-error" @endif
                           class="campo tabular-nums" />
                </div>

                <div class="w-full sm:w-48">
                    <label for="fecha_fin" class="etiqueta">Hasta</label>
                    <input type="date" id="fecha_fin" name="fecha_fin"
                           value="{{ $fechaFin }}"
                           @if ($rangoValido && $fechaInicio !== '') min="{{ $fechaInicio }}" @endif
                           @if ($erroresFiltro->has('fecha_fin')) aria-invalid="true" aria-describedby="filtro-fechas-error" @endif
                           class="campo tabular-nums" />
                </div>

                <div class="flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primario">
                        Aplicar filtro
                    </button>

                    @if ($hayFiltro || ! $rangoValido)
                        <a href="{{ url()->current() }}" class="btn btn-fantasma">
                            <x-icono nombre="cerrar" class="size-4" />
                            Quitar filtro
                        </a>
                    @endif
                </div>
            </div>

            @unless ($rangoValido)
                <div id="filtro-fechas-error" role="alert" class="aviso mt-4 bg-peligro-100 text-peligro">
                    <x-icono nombre="alerta" class="mt-0.5 size-5" />
                    <ul class="space-y-1">
                        @foreach ($erroresFiltro->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endunless
        </form>

        @if ($hayFiltro)
            <p role="status" class="mt-4 text-[15px] text-tinta-suave">
                {{ $partidas->total() }} {{ $partidas->total() === 1 ? 'partida' : 'partidas' }} {{ $textoFiltro }}.
                El libro diario se genera con este mismo filtro.
            </p>
        @endif

        <div class="mt-8 space-y-6">
            @forelse ($partidas as $partida)
                @php
                    $rutaDetalle = $puedeEditar ? route('admin.partidas.show', $partida) : route('public.partidas.show', $partida);
                @endphp

                <article aria-labelledby="partida-{{ $partida->id }}" class="overflow-hidden rounded-marca border border-linea bg-blanco">
                    <header class="flex flex-wrap items-start justify-between gap-x-6 gap-y-4 border-b border-linea px-5 py-4">
                        <div class="min-w-0">
                            <h2 id="partida-{{ $partida->id }}" class="text-lg font-semibold text-azul">
                                <a href="{{ $rutaDetalle }}" class="hover:underline">
                                    Partida #{{ $partida->asiento }}
                                </a>
                                <span class="ml-2 text-[15px] font-normal text-tinta-suave tabular-nums">{{ $partida->fecha->format('d/m/Y') }}</span>
                            </h2>
                            <p class="mt-1 text-[15px] leading-relaxed text-azul">{{ $partida->concepto }}</p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ $rutaDetalle }}" class="btn btn-secundario btn-chico">
                                <x-icono nombre="archivo" class="size-4" />
                                Ver detalle
                            </a>

                            @if ($puedeEditar)
                                <a href="{{ route('admin.partidas.edit', $partida) }}" class="btn btn-secundario btn-chico">
                                    <x-icono nombre="lapiz" class="size-4" />
                                    Editar
                                </a>

                                <form method="POST" action="{{ route('admin.partidas.destroy', $partida) }}"
                                      onsubmit="return confirm('¿Eliminar la partida #{{ $partida->asiento }} y todos sus movimientos? Esta acción no se puede deshacer.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-peligro btn-chico">
                                        <x-icono nombre="basura" class="size-4" />
                                        Eliminar
                                    </button>
                                </form>
                            @endif
                        </div>
                    </header>

                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[40rem] border-collapse text-left text-[15px]">
                            <thead class="border-b border-linea text-sm text-tinta-suave">
                                <tr>
                                    <th scope="col" class="w-28 px-5 py-3 font-medium">Código</th>
                                    <th scope="col" class="px-5 py-3 font-medium">Cuenta</th>
                                    <th scope="col" class="w-40 px-5 py-3 text-right font-medium">Cargo</th>
                                    <th scope="col" class="w-40 px-5 py-3 text-right font-medium">Abono</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-linea">
                                @foreach ($partida->detalles->sortBy(fn ($d) => (float) $d->cargo > 0 ? 0 : 1) as $detalle)
                                    <tr>
                                        <td class="px-5 py-3 tabular-nums text-tinta-suave">{{ $detalle->cuenta?->codigo }}</td>
                                        <td class="px-5 py-3 {{ (float) $detalle->cargo > 0 ? '' : 'pl-10' }}">{{ $detalle->cuenta?->cuenta }}</td>
                                        <td class="px-5 py-3 text-right tabular-nums">
                                            {{ (float) $detalle->cargo > 0 ? '$' . number_format((float) $detalle->cargo, 2) : '' }}
                                        </td>
                                        <td class="px-5 py-3 text-right tabular-nums">
                                            {{ (float) $detalle->abono > 0 ? '$' . number_format((float) $detalle->abono, 2) : '' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="border-t border-linea bg-neutro/60">
                                <tr>
                                    <th scope="row" colspan="2" class="px-5 py-3 text-left font-medium text-tinta-suave">
                                        {{ $partida->tipodocumento->value }}: {{ $partida->numerodocumento }}
                                        @if ($partida->tiene_documento)
                                            . <a href="{{ route('public.partidas.documento', $partida) }}" target="_blank" rel="noopener"
                                                class="inline-flex items-center gap-1 font-medium text-azul underline decoration-aqua decoration-1 underline-offset-4 hover:decoration-2">
                                                Ver documento
                                            </a>
                                        @endif
                                    </th>
                                    <th scope="row" colspan="2" class="px-5 py-3 text-left font-medium text-tinta-suave">
                                        @if ($partida->usuario)
                                            Registrada por {{ $partida->usuario->name }}
                                        @endif
                                    </th>
                                    <th scope="row" colspan="2" class="px-5 py-3 text-right font-medium text-tinta-suave">
                                        @if ($partida->esta_cuadrada)
                                            Totales
                                        @else
                                            <span class="inline-flex items-center gap-1.5 text-peligro">
                                                <x-icono nombre="alerta" class="size-4" />
                                                Partida descuadrada
                                            </span>
                                        @endif
                                    </th>
                                    <td class="px-5 py-3 text-right font-semibold text-azul tabular-nums">${{ number_format($partida->total_cargo, 2) }}</td>
                                    <td class="px-5 py-3 text-right font-semibold text-azul tabular-nums">${{ number_format($partida->total_abono, 2) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </article>
            @empty
                <div class="rounded-marca border border-dashed border-azul/30 px-5 py-12 text-center">
                    <p class="text-tinta-suave">
                        @if ($hayFiltro)
                            No hay partidas registradas {{ $textoFiltro }}.
                        @else
                            No hay partidas registradas todavía.
                        @endif
                    </p>
                    @if ($hayFiltro)
                        <a href="{{ url()->current() }}" class="btn btn-secundario mt-4">
                            <x-icono nombre="cerrar" class="size-4" />
                            Quitar filtro
                        </a>
                    @elseif ($puedeEditar)
                        <a href="{{ route('admin.partidas.create') }}" class="btn btn-secundario mt-4">
                            <x-icono nombre="mas" class="size-4" />
                            Nueva partida
                        </a>
                    @endif
                </div>
            @endforelse
        </div>

        <x-paginacion :paginador="$partidas" nombre="partidas" />
    </div>
@endsection