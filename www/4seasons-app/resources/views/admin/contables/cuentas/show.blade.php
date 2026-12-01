@extends('layouts.app')

@section('title', '4Seasons | Cuenta T ' . $cuenta->codigo)

@section('content')
    @php
        $fmt = fn (string $f) => \Illuminate\Support\Carbon::parse($f)->format('d/m/Y');
        $filtraInicio = $hayFiltroFechas && $fechaInicio !== '';
        $filtraFin = $hayFiltroFechas && $fechaFin !== '';
        $textoRango = match (true) {
            ! $hayFiltroFechas => '',
            $filtraInicio && $filtraFin => 'del ' . $fmt($fechaInicio) . ' al ' . $fmt($fechaFin),
            $filtraInicio => 'desde el ' . $fmt($fechaInicio),
            default => 'hasta el ' . $fmt($fechaFin),
        };
        $rangoValido = $erroresFiltro->isEmpty();

        // Con fecha de inicio, el saldo inicial más los movimientos previos forman el saldo anterior
        $etiquetaApertura = $filtraInicio ? 'Saldo anterior al ' . $fmt($fechaInicio) : 'Saldo inicial';
        $etiquetaFinal = $filtraFin ? 'Saldo al ' . $fmt($fechaFin) : 'Saldo final';

        $ladoDebe = collect();
        $ladoHaber = collect();

        if (abs($saldoApertura) > 0) {
            ($aperturaEnDebe ? $ladoDebe : $ladoHaber)->push(['inicial' => true, 'monto' => abs($saldoApertura)]);
        }

        foreach ($debe as $m) {
            $ladoDebe->push(['inicial' => false, 'partida' => $m->partida, 'monto' => (float) $m->cargo]);
        }
        foreach ($haber as $m) {
            $ladoHaber->push(['inicial' => false, 'partida' => $m->partida, 'monto' => (float) $m->abono]);
        }

        $renglones = max($ladoDebe->count(), $ladoHaber->count(), 1);

        $diferencia = round($sumaDebe - $sumaHaber, 2);
        $contrarioANaturaleza = $saldoFinal < 0;

        $puedeEditar = auth()->check() && in_array(auth()->user()->role->value, ['admin', 'contador']);
        $rutaVolverCuentas = $puedeEditar ? route('admin.cuentas.index') : route('public.cuentas.index');
    @endphp

    <div class="mx-auto max-w-5xl px-4 pt-6 pb-24 sm:px-6 lg:px-8">
        <a href="{{ $rutaVolverCuentas }}" class="btn btn-fantasma btn-chico -ml-3">
            <x-icono nombre="flecha-izq" class="size-4" />
            Volver a cuentas
        </a>

        <div class="mt-4 flex flex-wrap items-end justify-between gap-x-8 gap-y-5 border-b border-linea pb-8">
            <div class="min-w-0 max-w-2xl">
                <p class="text-sm font-medium text-tinta-suave tabular-nums">Cuenta {{ $cuenta->codigo }}</p>
                <h1 class="mt-1 text-3xl leading-tight font-semibold tracking-[-0.02em] text-azul sm:text-4xl">
                    {{ $cuenta->cuenta }}
                </h1>
                <p class="mt-2 text-[15px] leading-relaxed text-tinta-suave">
                    {{ $cuenta->tipocuenta->value }} - Naturaleza {{ strtolower($cuenta->tiposaldo) }}
                </p>
            </div>

            @if ($puedeEditar)
                <div class="flex flex-wrap gap-3">
                    <a href="{{ route('admin.cuentas.edit', $cuenta) }}" class="btn btn-primario">
                        <x-icono nombre="lapiz" class="size-5" />
                        Editar cuenta
                    </a>

                    @if ($totalMovimientos > 0)
                        <button type="button" disabled
                                title="Tiene {{ $totalMovimientos }} movimientos en partidas"
                                class="btn btn-peligro">
                            <x-icono nombre="basura" class="size-5" />
                            Eliminar
                        </button>
                    @else
                        <form method="POST" action="{{ route('admin.cuentas.destroy', $cuenta) }}"
                              onsubmit="return confirm('¿Eliminar la cuenta {{ $cuenta->codigo }}? Esta acción no se puede deshacer.');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-peligro">
                                <x-icono nombre="basura" class="size-5" />
                                Eliminar
                            </button>
                        </form>
                    @endif
                </div>
            @endif
        </div>

        @if (session('status'))
            <div role="status" class="aviso mt-6 bg-exito-100 font-medium text-exito">
                <x-icono nombre="check" class="mt-0.5 size-5" />
                <p>{{ session('status') }}</p>
            </div>
        @endif

        @if ($contrarioANaturaleza)
            <div role="alert" class="aviso mt-6 bg-peligro-100 text-peligro">
                <x-icono nombre="alerta" class="mt-0.5 size-5" />
                <p>
                    El saldo de esta cuenta es contrario a su naturaleza {{ strtolower($cuenta->tiposaldo) }}.
                    Revisa los movimientos o la naturaleza de la cuenta.
                </p>
            </div>
        @endif

        <form method="GET" action="{{ url()->current() }}" aria-labelledby="titulo-filtro-fechas"
              class="mt-8 rounded-marca-lg border border-linea bg-blanco p-5 sm:p-6">
            <h2 id="titulo-filtro-fechas" class="text-base font-semibold text-azul">Filtrar por rango de fechas</h2>
            <p class="mt-1 text-sm text-tinta-suave">
                Por defecto se muestra el mes actual. Los movimientos anteriores a la fecha de inicio se suman al saldo anterior.
                Puedes indicar solo una de las dos fechas para un rango abierto, o dejar ambas vacías para ver todos los movimientos.
            </p>

            <div class="mt-4 flex flex-wrap items-end gap-3">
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

                    @unless ($esMesActual)
                        <a href="{{ url()->current() }}" class="btn btn-secundario">
                            Mes actual
                        </a>
                    @endunless

                    @if ($hayFiltroFechas || ! $rangoValido)
                        <a href="{{ url()->current() . '?' . http_build_query(['fecha_inicio' => '', 'fecha_fin' => '']) }}" class="btn btn-fantasma">
                            <x-icono nombre="cerrar" class="size-4" />
                            Ver todos los movimientos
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

        @if ($hayFiltroFechas)
            <p role="status" class="mt-4 text-[15px] text-tinta-suave">
                {{ $esMesActual ? 'Mes actual:' : '' }}
                {{ $movimientosPeriodo }} {{ $movimientosPeriodo === 1 ? 'movimiento' : 'movimientos' }} {{ $textoRango }}
            </p>
        @endif

        <section aria-labelledby="titulo-resumen" class="mt-8">
            <h2 id="titulo-resumen" class="sr-only">Resumen de la cuenta</h2>

            <dl class="grid gap-x-5 gap-y-6 rounded-marca-lg border border-linea bg-blanco p-6 sm:grid-cols-4 sm:p-8">
                <div>
                    <dt class="text-sm text-tinta-suave">{{ $etiquetaApertura }}</dt>
                    <dd class="mt-1 text-[15px] font-medium tabular-nums {{ $saldoApertura < 0 ? 'text-peligro' : 'text-azul' }}">
                        {{ $saldoApertura < 0 ? '-' : '' }}${{ number_format(abs($saldoApertura), 2) }}
                    </dd>
                </div>
                <div>
                    <dt class="text-sm text-tinta-suave">Total cargos</dt>
                    <dd class="mt-1 text-[15px] font-medium text-azul tabular-nums">${{ number_format($totalCargos, 2) }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-tinta-suave">Total abonos</dt>
                    <dd class="mt-1 text-[15px] font-medium text-azul tabular-nums">${{ number_format($totalAbonos, 2) }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-tinta-suave">{{ $etiquetaFinal }}</dt>
                    <dd class="mt-1 text-[15px] font-semibold tabular-nums {{ $contrarioANaturaleza ? 'text-peligro' : 'text-azul' }}">
                        {{ $saldoFinal < 0 ? '-' : '' }}${{ number_format(abs($saldoFinal), 2) }}
                    </dd>
                </div>
            </dl>
        </section>

        <section aria-labelledby="titulo-cuenta-t" class="mt-10 border-t border-linea pt-10">
            <div class="max-w-2xl">
                <h2 id="titulo-cuenta-t" class="text-xl font-semibold text-azul">Mayorización</h2>
            </div>

            <div class="mt-6 overflow-x-auto rounded-marca-lg border border-linea bg-blanco p-6 sm:p-8">
                <div class="min-w-[36rem]">
                    <div class="border-b-2 border-azul pb-3 text-center">
                        <p class="text-sm text-tinta-suave tabular-nums">{{ $cuenta->codigo }}</p>
                        <p class="text-lg font-semibold text-azul">{{ $cuenta->cuenta }}</p>
                        @if ($hayFiltroFechas)
                            <p class="mt-0.5 text-sm text-tinta-suave tabular-nums">Movimientos {{ $textoRango }}</p>
                        @endif
                    </div>

                    <table class="w-full border-collapse text-left text-[15px]">
                        <caption class="sr-only">Cuenta T de {{ $cuenta->cuenta }}</caption>
                        <thead class="text-sm text-tinta-suave">
                            <tr>
                                <th scope="col" colspan="2" class="w-1/2 border-r-2 border-azul px-4 py-3 text-center font-medium">Debe</th>
                                <th scope="col" colspan="2" class="w-1/2 px-4 py-3 text-center font-medium">Haber</th>
                            </tr>
                        </thead>
                        <tbody>
                            @for ($i = 0; $i < $renglones; $i++)
                                @php($izq = $ladoDebe->get($i))
                                @php($der = $ladoHaber->get($i))
                                <tr>
                                    {{-- Debe --}}
                                    <td class="px-4 py-2">
                                        @if ($izq)
                                            @if ($izq['inicial'])
                                                <span class="text-tinta-suave italic">{{ $etiquetaApertura }}</span>
                                            @else
                                                @php($rutaPartidaIzq = $puedeEditar ? route('admin.partidas.show', $izq['partida']) : route('public.partidas.show', $izq['partida']))
                                                <a href="{{ $rutaPartidaIzq }}" class="font-medium text-azul hover:underline">
                                                    Partida #{{ $izq['partida']->asiento }}
                                                </a>
                                                <span class="ml-1 text-sm text-tinta-suave tabular-nums">{{ $izq['partida']->fecha->format('d/m/Y') }}</span>
                                            @endif
                                        @elseif ($i === 0 && $ladoDebe->isEmpty())
                                            <span class="text-sm text-tinta-suave">{{ $hayFiltroFechas ? 'Sin cargos en el período' : 'Sin cargos' }}</span>
                                        @endif
                                    </td>
                                    <td class="border-r-2 border-azul px-4 py-2 text-right tabular-nums">
                                        {{ $izq ? '$' . number_format($izq['monto'], 2) : '' }}
                                    </td>

                                    {{-- Haber --}}
                                    <td class="px-4 py-2">
                                        @if ($der)
                                            @if ($der['inicial'])
                                                <span class="text-tinta-suave italic">{{ $etiquetaApertura }}</span>
                                            @else
                                                @php($rutaPartidaDer = $puedeEditar ? route('admin.partidas.show', $der['partida']) : route('public.partidas.show', $der['partida']))
                                                <a href="{{ $rutaPartidaDer }}" class="font-medium text-azul hover:underline">
                                                    Partida #{{ $der['partida']->asiento }}
                                                </a>
                                                <span class="ml-1 text-sm text-tinta-suave tabular-nums">{{ $der['partida']->fecha->format('d/m/Y') }}</span>
                                            @endif
                                        @elseif ($i === 0 && $ladoHaber->isEmpty())
                                            <span class="text-sm text-tinta-suave">{{ $hayFiltroFechas ? 'Sin abonos en el período' : 'Sin abonos' }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-2 text-right tabular-nums">
                                        {{ $der ? '$' . number_format($der['monto'], 2) : '' }}
                                    </td>
                                </tr>
                            @endfor
                        </tbody>
                        <tfoot>
                            {{-- Sumas de cada lado --}}
                            <tr class="border-t border-linea">
                                <th scope="row" class="px-4 py-3 font-medium text-tinta-suave">Sumas</th>
                                <td class="border-r-2 border-azul px-4 py-3 text-right font-semibold text-azul tabular-nums">${{ number_format($sumaDebe, 2) }}</td>
                                <th scope="row" class="px-4 py-3 font-medium text-tinta-suave">Sumas</th>
                                <td class="px-4 py-3 text-right font-semibold text-azul tabular-nums">${{ number_format($sumaHaber, 2) }}</td>
                            </tr>

                            {{-- Saldo --}}
                            <tr class="border-t-2 border-azul bg-neutro/60">
                                @if ($diferencia > 0)
                                    <th scope="row" class="px-4 py-3 font-semibold {{ $contrarioANaturaleza ? 'text-peligro' : 'text-azul' }}">Saldo deudor</th>
                                    <td class="border-r-2 border-azul px-4 py-3 text-right font-semibold tabular-nums {{ $contrarioANaturaleza ? 'text-peligro' : 'text-azul' }}">${{ number_format($diferencia, 2) }}</td>
                                    <td class="px-4 py-3"></td>
                                    <td class="px-4 py-3"></td>
                                @elseif ($diferencia < 0)
                                    <td class="px-4 py-3"></td>
                                    <td class="border-r-2 border-azul px-4 py-3"></td>
                                    <th scope="row" class="px-4 py-3 font-semibold {{ $contrarioANaturaleza ? 'text-peligro' : 'text-azul' }}">Saldo acreedor</th>
                                    <td class="px-4 py-3 text-right font-semibold tabular-nums {{ $contrarioANaturaleza ? 'text-peligro' : 'text-azul' }}">${{ number_format(abs($diferencia), 2) }}</td>
                                @else
                                    <th scope="row" colspan="4" class="px-4 py-3 text-center font-medium text-tinta-suave">
                                        Cuenta saldada ($0.00)
                                    </th>
                                @endif
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </section>
    </div>
@endsection