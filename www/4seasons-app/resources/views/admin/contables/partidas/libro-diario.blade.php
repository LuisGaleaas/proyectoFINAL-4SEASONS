@extends('layouts.app')

@section('title', '4Seasons | Libro diario')

@section('content')
    @php
        $nombreEmpresa = $empresa->nombre ?? '4Seasons';
        $dinero = fn ($v) => (float) $v > 0 ? '$' . number_format((float) $v, 2) : '';
        $cuadra = round($totalCargos - $totalAbonos, 2) == 0.00;
        $filtros = request()->except(['page', 'imprimir']);
        $volver = request()->routeIs('admin.*') ? route('admin.partidas.index', $filtros) : route('public.partidas.index', $filtros);
    @endphp

    <div id="libro-diario" class="mx-auto max-w-5xl px-4 pt-6 pb-24 sm:px-6 lg:px-8 print:max-w-none print:p-0 print:[page:libro-diario] print:[-webkit-print-color-adjust:exact] print:[print-color-adjust:exact]">

        {{-- Encabezado que solo sale en el papel --}}
        <div class="mb-6 hidden items-center justify-between border-b-2 border-azul pb-4 print:flex">
            <div class="flex items-center gap-4">
                <img src="{{ asset('images/marca/4seasons-logo.svg') }}" alt="4Seasons" class="h-12 w-auto print:h-auto print:w-[150px]" />
                <div>
                    <h2 class="text-xl font-bold text-azul">{{ $nombreEmpresa }}</h2>
                    <p class="text-xs text-tinta-suave">
                        {{ $empresa->giro ?? 'Comercialización de prendas de vestir y accesorios' }}
                    </p>
                </div>
            </div>
            <div class="text-right text-xs text-azul">
                <p class="font-semibold">Libro diario</p>
                <p>{{ $textoFiltro }}</p>
                <p>Moneda: dólares (USD)</p>
            </div>
        </div>

        {{-- Barra que solo se ve en pantalla --}}
        <div class="flex flex-wrap items-end justify-between gap-x-8 gap-y-5 border-b border-linea pb-8 print:hidden">
            <div class="min-w-0 max-w-2xl">
                <a href="{{ $volver }}" class="btn btn-fantasma btn-chico -ml-3">
                    <x-icono nombre="flecha-izq" class="size-4" />
                    Volver al registro
                </a>

                <h1 class="mt-3 text-3xl leading-tight font-semibold tracking-[-0.02em] text-azul sm:text-4xl">
                    Libro diario
                </h1>
                <p class="mt-2 text-[15px] leading-relaxed text-tinta-suave">
                    {{ $textoFiltro }}. En el cuadro de impresión elige <strong>Guardar como PDF</strong> para descargarlo.
                </p>
            </div>

            <button type="button" id="btn-imprimir-diario" class="btn btn-primario">
                <x-icono nombre="imprimir" class="size-5" />
                Imprimir / Guardar como PDF
            </button>
        </div>

        @if ($partidas->isEmpty())
            <p role="status" class="mt-8 rounded-marca border border-linea bg-blanco px-5 py-10 text-center text-tinta-suave print:border-0">
                No hay partidas que coincidan con el filtro aplicado.
            </p>
        @else
            <div class="mt-8 overflow-x-auto rounded-marca-lg border border-linea bg-blanco print:mt-0 print:overflow-visible print:rounded-none print:border-0">
                <table class="w-full min-w-[40rem] border-collapse text-left text-[15px] print:min-w-0 print:text-[11px]">
                    <thead class="border-b border-linea text-sm text-tinta-suave print:text-[10px]">
                        <tr>
                            <th scope="col" class="w-28 px-5 py-3 font-medium print:px-2 print:py-1">Código</th>
                            <th scope="col" class="px-5 py-3 font-medium print:px-2 print:py-1">Cuenta</th>
                            <th scope="col" class="w-40 px-5 py-3 text-right font-medium print:px-2 print:py-1">Debe</th>
                            <th scope="col" class="w-40 px-5 py-3 text-right font-medium print:px-2 print:py-1">Haber</th>
                        </tr>
                    </thead>

                    @foreach ($partidas as $partida)
                        <tbody class="border-b border-linea print:break-inside-avoid">
                            {{-- Cabecera del asiento --}}
                            <tr class="bg-neutro/60">
                                <td colspan="4" class="px-5 py-3 print:px-2 print:py-1.5">
                                    <span class="font-semibold text-azul">
                                        Partida #{{ $partida->asiento }}
                                    </span>
                                    <span class="ml-2 tabular-nums text-tinta-suave">{{ $partida->fecha->format('d/m/Y') }}</span>
                                    <span class="ml-2 text-tinta-suave">· {{ $partida->tipodocumento?->value }} {{ $partida->numerodocumento }}</span>
                                    <span class="block text-azul">{{ $partida->concepto }}</span>
                                </td>
                            </tr>

                            {{-- Primero los cargos y después los abonos --}}
                            @foreach ($partida->detalles->sortBy(fn ($d) => (float) $d->cargo > 0 ? 0 : 1) as $detalle)
                                <tr class="border-t border-linea/60">
                                    <td class="px-5 py-2.5 tabular-nums text-tinta-suave print:px-2 print:py-1">{{ $detalle->cuenta?->codigo }}</td>
                                    <td class="px-5 py-2.5 print:px-2 print:py-1 {{ (float) $detalle->cargo > 0 ? '' : 'pl-10 print:pl-6' }}">{{ $detalle->cuenta?->cuenta }}</td>
                                    <td class="px-5 py-2.5 text-right tabular-nums print:px-2 print:py-1">{{ $dinero($detalle->cargo) }}</td>
                                    <td class="px-5 py-2.5 text-right tabular-nums print:px-2 print:py-1">{{ $dinero($detalle->abono) }}</td>
                                </tr>
                            @endforeach

                            {{-- Totales del asiento --}}
                            <tr class="border-t border-linea text-[15px] print:text-[11px]">
                                <td colspan="2" class="px-5 py-2.5 text-right font-medium text-tinta-suave print:px-2 print:py-1">
                                    Totales de la partida #{{ $partida->asiento }}
                                </td>
                                <td class="px-5 py-2.5 text-right font-semibold tabular-nums text-azul print:px-2 print:py-1">${{ number_format((float) $partida->total_cargo, 2) }}</td>
                                <td class="px-5 py-2.5 text-right font-semibold tabular-nums text-azul print:px-2 print:py-1">${{ number_format((float) $partida->total_abono, 2) }}</td>
                            </tr>
                        </tbody>
                    @endforeach

                    <tfoot class="border-t-2 border-azul bg-neutro/60 print:break-inside-avoid">
                        <tr>
                            <th scope="row" colspan="2" class="px-5 py-3.5 text-right font-semibold text-azul print:px-2 print:py-2">
                                Sumas iguales del libro diario
                            </th>
                            <td class="px-5 py-3.5 text-right font-semibold tabular-nums text-azul print:px-2 print:py-2">${{ number_format($totalCargos, 2) }}</td>
                            <td class="px-5 py-3.5 text-right font-semibold tabular-nums text-azul print:px-2 print:py-2">${{ number_format($totalAbonos, 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <p role="status" class="mt-4 text-sm font-medium {{ $cuadra ? 'text-exito' : 'text-peligro' }}">
                {{ $partidas->count() }} {{ $partidas->count() === 1 ? 'partida' : 'partidas' }}.
                {{ $cuadra ? 'Los cargos y los abonos cuadran.' : 'Atención: los cargos y los abonos no cuadran.' }}
            </p>

            {{-- Pie de firmas, solo en el papel --}}
            <div class="mt-16 hidden justify-between gap-12 text-center text-[11px] text-azul print:flex print:break-inside-avoid">
                <div class="w-1/3 border-t border-azul pt-1">Elaborado por</div>
                <div class="w-1/3 border-t border-azul pt-1">Revisado por</div>
                <div class="w-1/3 border-t border-azul pt-1">Autorizado por</div>
            </div>
        @endif
    </div>

    <script src="{{ asset('js/admin/contables/partidas/libro-diario.js') }}" defer></script>
@endsection
