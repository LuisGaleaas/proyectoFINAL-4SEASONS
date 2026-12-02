@extends('layouts.app')

@section('title', '4Seasons | Libro mayor')

@section('content')
    @php
        $nombreEmpresa = $empresa->nombre ?? '4Seasons';
        $prefijoPartidas = auth()->check() && in_array(auth()->user()->role->value, ['admin', 'contador']) ? 'admin' : 'public';

        $fmt = fn (string $f) => \Illuminate\Support\Carbon::parse($f)->format('d/m/Y');
        $inicio = $fmt($mayor['fecha_inicio']);
        $corte = $fmt($mayor['fecha_corte']);

        // Montos: negativos con signo (saldo contrario a la naturaleza de la cuenta)
        $dinero = fn (float|int $v): string => ($v < 0 ? '-$' : '$') . number_format(abs($v), 2);
        $tono = fn (float|int $v): string => $v < 0 ? 'text-peligro' : '';

        $urlExcel = route('public.libro-mayor.excel', request()->query());
        $urlCsv = route('public.libro-mayor.csv', request()->query());

        $hayFiltros = request()->hasAny(['cuenta_id', 'fecha_inicio', 'fecha_corte', 'solo_actividad']);
        $diferencia = round($mayor['total_cargos'] - $mayor['total_abonos'], 2);
        $cuentaFiltrada = $mayor['cuenta_id'] !== null;
    @endphp

    {{-- Impresión: hoja carta horizontal (@page libro-mayor en resources/css/app.css) y colores exactos --}}
    <div id="libro-mayor" class="mx-auto max-w-6xl px-4 pt-6 pb-24 sm:px-6 lg:px-8 print:max-w-none print:p-0 print:[page:libro-mayor] print:[-webkit-print-color-adjust:exact] print:[print-color-adjust:exact]">

        {{-- Encabezado institucional exclusivo para impresión / PDF --}}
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
                <p class="font-semibold">Libro mayor</p>
                <p>Período: <strong>{{ $inicio }}</strong> al <strong>{{ $corte }}</strong></p>
                <p>Moneda: dólares (USD)</p>
            </div>
        </div>

        {{-- Encabezado en pantalla --}}
        <div class="mt-4 flex flex-wrap items-end justify-between gap-x-8 gap-y-5 border-b border-linea pb-8 print:hidden">
            <div class="min-w-0 max-w-2xl">
                <h1 class="text-3xl leading-tight font-semibold tracking-[-0.02em] text-azul sm:text-4xl">
                    Libro mayor
                </h1>
                <p class="mt-2 text-[15px] leading-relaxed text-tinta-suave">
                    {{ $nombreEmpresa }}: movimientos de cada cuenta en orden cronológico, con su saldo corrido, en dólares (USD).
                </p>
            </div>

            <div class="flex flex-wrap gap-3">
                <a href="{{ $urlExcel }}" class="btn btn-secundario">
                    <x-icono nombre="flecha-abajo" class="size-5" />
                    Excel
                </a>
                <a href="{{ $urlCsv }}" class="btn btn-secundario">
                    <x-icono nombre="flecha-abajo" class="size-5" />
                    CSV
                </a>
                <button type="button" onclick="window.print()" class="btn btn-secundario">
                    <x-icono nombre="imprimir" class="size-5" />
                    Imprimir / PDF
                </button>
            </div>
        </div>

        {{-- Filtro por período y cuenta --}}
        <form method="GET" action="{{ url()->current() }}" aria-labelledby="titulo-filtro-mayor"
              class="mt-8 rounded-marca-lg border border-linea bg-blanco p-5 sm:p-6 print:hidden">
            <h2 id="titulo-filtro-mayor" class="text-base font-semibold text-azul">Período y cuenta</h2>
            <p class="mt-1 text-sm text-tinta-suave">
                Por defecto se muestra el mes actual. Cada cuenta abre con su saldo al inicio del período
                (saldo inicial del catálogo más los movimientos anteriores).
            </p>

            <div class="mt-4 flex flex-wrap items-end gap-3">
                <div class="w-full sm:min-w-72 sm:flex-1">
                    <label for="cuenta_id" class="etiqueta">Cuenta</label>
                    <select id="cuenta_id" name="cuenta_id" class="campo">
                        <option value="">Todas las cuentas ({{ $mayor['cuentas_catalogo']->count() }})</option>
                        @foreach ($mayor['cuentas_catalogo'] as $c)
                            <option value="{{ $c->id }}" @selected($mayor['cuenta_id'] === $c->id)>
                                {{ $c->codigo }} · {{ $c->cuenta }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="w-full sm:w-44">
                    <label for="fecha_inicio" class="etiqueta">Desde</label>
                    <input type="date" id="fecha_inicio" name="fecha_inicio"
                           value="{{ $mayor['fecha_inicio'] }}"
                           max="{{ $mayor['fecha_corte'] }}"
                           class="campo tabular-nums" />
                </div>

                <div class="w-full sm:w-44">
                    <label for="fecha_corte" class="etiqueta">Hasta (corte)</label>
                    <input type="date" id="fecha_corte" name="fecha_corte"
                           value="{{ $mayor['fecha_corte'] }}"
                           min="{{ $mayor['fecha_inicio'] }}"
                           class="campo tabular-nums" />
                </div>

                <div class="flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primario">Aplicar filtro</button>

                    @if ($hayFiltros)
                        <a href="{{ url()->current() }}" class="btn btn-fantasma">
                            <x-icono nombre="cerrar" class="size-4" />
                            {{ $mayor['es_mes_actual'] ? 'Quitar filtro' : 'Volver al mes actual' }}
                        </a>
                    @endif
                </div>
            </div>

            <label class="mt-4 inline-flex cursor-pointer items-center gap-2.5 text-[15px] text-azul">
                <input type="checkbox" name="solo_actividad" value="1" @checked($mayor['solo_con_actividad'])
                       class="size-4 accent-aqua-600" />
                Solo cuentas con saldo o movimientos
            </label>
        </form>

        <p role="status" class="mt-4 text-[15px] text-tinta-suave print:hidden">
            {{ $mayor['es_mes_actual'] ? 'Mes actual:' : '' }}
            {{ $mayor['total_movimientos'] }} {{ $mayor['total_movimientos'] === 1 ? 'movimiento' : 'movimientos' }}
            en {{ $mayor['total_folios'] }} {{ $mayor['total_folios'] === 1 ? 'cuenta' : 'cuentas' }}
            del {{ $inicio }} al {{ $corte }}
        </p>

        @if ($mayor['total_movimientos'] === 0)
            <div role="alert" class="aviso mt-4 bg-aviso-100 text-aviso print:hidden">
                <x-icono nombre="alerta" class="mt-0.5 size-5" />
                <p>No hay movimientos en este rango. El mayor solo muestra los saldos de apertura de cada cuenta.</p>
            </div>
        @endif

        {{-- Indicadores del período --}}
        <div class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div class="rounded-marca border border-linea bg-blanco p-5">
                <p class="text-sm text-tinta-suave">Cuentas mostradas</p>
                <p class="mt-1 text-2xl font-semibold tabular-nums text-azul">{{ $mayor['total_folios'] }}</p>
            </div>

            <div class="rounded-marca border border-linea bg-blanco p-5">
                <p class="text-sm text-tinta-suave">Total debe (cargos)</p>
                <p class="mt-1 text-2xl font-semibold tabular-nums text-azul">{{ $dinero($mayor['total_cargos']) }}</p>
            </div>

            <div class="rounded-marca border border-linea bg-blanco p-5">
                <p class="text-sm text-tinta-suave">Total haber (abonos)</p>
                <p class="mt-1 text-2xl font-semibold tabular-nums text-azul">{{ $dinero($mayor['total_abonos']) }}</p>
            </div>

            <div class="rounded-marca border border-linea bg-blanco p-5">
                <p class="text-sm text-tinta-suave">Sumas iguales</p>
                @if ($cuentaFiltrada)
                    <p class="mt-1 text-[15px] font-medium text-tinta-suave">No aplica a una sola cuenta</p>
                @elseif ($mayor['cuadra_mayor'])
                    <p class="mt-1 flex items-center gap-1.5 text-2xl font-semibold text-exito">
                        <x-icono nombre="check" class="size-6" />
                        Cuadra
                    </p>
                @else
                    <p class="mt-1 text-2xl font-semibold tabular-nums text-peligro">{{ $dinero(abs($diferencia)) }}</p>
                    <p class="text-sm text-peligro">de diferencia entre debe y haber</p>
                @endif
            </div>
        </div>

        @if ($mayor['folios']->isNotEmpty())
            {{-- Búsqueda en pantalla y control de cuentas desplegadas --}}
            <div class="mt-8 flex flex-wrap items-end justify-between gap-3 border-b border-linea pb-4 print:hidden">
                <div class="w-full sm:w-80">
                    <label for="lm-buscar" class="etiqueta">Buscar en el mayor</label>
                    <input type="search" id="lm-buscar" autocomplete="off"
                           placeholder="Código, cuenta, concepto o documento"
                           aria-controls="lm-folios"
                           class="campo campo-compacto" />
                </div>

                <div class="flex gap-2">
                    <button type="button" data-lm-todos="abrir" class="btn btn-secundario btn-chico">Expandir todas</button>
                    <button type="button" data-lm-todos="cerrar" class="btn btn-secundario btn-chico">Contraer todas</button>
                </div>
            </div>

            <p id="lm-sin-resultados" role="status" class="mt-6 rounded-marca border border-linea bg-blanco px-5 py-10 text-center text-tinta-suave print:hidden" hidden>
                Ninguna cuenta ni movimiento coincide con la búsqueda.
            </p>
        @endif

        {{-- Folios del mayor, uno por cuenta --}}
        <div id="lm-folios" class="mt-6 space-y-6">
            @forelse ($mayor['folios'] as $folio)
                @php
                    $esDeudora = $folio['tiposaldo'] === 'Deudor';
                    $idCuerpo = 'lm-cuerpo-' . $folio['id'];
                    $numMovs = $folio['movimientos']->count();
                @endphp

                <article data-lm-folio
                         data-buscar="{{ \Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii($folio['codigo'] . ' ' . $folio['cuenta'] . ' ' . $folio['tipocuenta'])) }}"
                         aria-labelledby="lm-titulo-{{ $folio['id'] }}"
                         class="overflow-hidden rounded-marca border border-linea bg-blanco print:block">
                    <header class="flex flex-wrap items-start justify-between gap-x-6 gap-y-3 border-b border-linea px-5 py-4">
                        <div class="min-w-0">
                            <h2 id="lm-titulo-{{ $folio['id'] }}" class="text-lg font-semibold text-azul">
                                <span class="mr-1.5 font-medium text-tinta-suave tabular-nums">{{ $folio['codigo'] }}</span>
                                {{ $folio['cuenta'] }}
                            </h2>
                            <p class="mt-1 text-[15px] text-tinta-suave">
                                {{ $folio['tipocuenta'] }} · naturaleza {{ \Illuminate\Support\Str::lower($folio['tiposaldo']) }}
                                @if ($folio['es_reguladora'])
                                    · cuenta reguladora
                                @endif
                                · {{ $numMovs }} {{ $numMovs === 1 ? 'movimiento' : 'movimientos' }}
                            </p>
                        </div>

                        <div class="flex items-center gap-4">
                            <div class="text-right">
                                <p class="text-sm text-tinta-suave">Saldo al {{ $corte }}</p>
                                <p class="text-lg font-semibold tabular-nums {{ $folio['saldo_final'] < 0 ? 'text-peligro' : 'text-azul' }}">
                                    {{ $dinero($folio['saldo_final']) }}
                                </p>
                            </div>

                            <button type="button" data-lm-alternar
                                    aria-expanded="true" aria-controls="{{ $idCuerpo }}"
                                    class="btn btn-fantasma btn-chico print:hidden">
                                <span data-lm-texto>Ocultar</span>
                                <span class="sr-only">movimientos de {{ $folio['cuenta'] }}</span>
                            </button>
                        </div>
                    </header>

                    <div id="{{ $idCuerpo }}" data-lm-cuerpo class="overflow-x-auto print:block print:overflow-visible">
                        <table class="w-full min-w-[52rem] border-collapse text-left text-[15px] tabular-nums">
                            <caption class="sr-only">Movimientos de {{ $folio['codigo'] }} {{ $folio['cuenta'] }} del {{ $inicio }} al {{ $corte }}</caption>
                            <thead class="border-b border-linea text-sm text-tinta-suave">
                                <tr>
                                    <th scope="col" class="w-28 px-5 py-3 font-medium">Fecha</th>
                                    <th scope="col" class="w-24 px-5 py-3 font-medium">Partida</th>
                                    <th scope="col" class="w-36 px-5 py-3 font-medium">Documento</th>
                                    <th scope="col" class="px-5 py-3 font-medium">Concepto</th>
                                    <th scope="col" class="w-32 px-5 py-3 text-right font-medium">Debe</th>
                                    <th scope="col" class="w-32 px-5 py-3 text-right font-medium">Haber</th>
                                    <th scope="col" class="w-36 px-5 py-3 text-right font-medium">Saldo</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-linea">
                                <tr class="bg-neutro/60">
                                    <th scope="row" colspan="6" class="px-5 py-2.5 text-left text-sm font-semibold text-azul">
                                        Saldo al inicio del período ({{ $inicio }})
                                    </th>
                                    <td class="px-5 py-2.5 text-right font-semibold {{ $tono($folio['saldo_apertura']) ?: 'text-azul' }}">
                                        {{ $dinero($folio['saldo_apertura']) }}
                                    </td>
                                </tr>

                                @forelse ($folio['movimientos'] as $mov)
                                    <tr data-lm-movimiento class="print:table-row print:break-inside-avoid">
                                        <td class="px-5 py-3 whitespace-nowrap text-tinta-suave">{{ $mov['fecha'] }}</td>
                                        <td class="px-5 py-3 whitespace-nowrap">
                                            <a href="{{ route($prefijoPartidas . '.partidas.show', $mov['partida_id']) }}"
                                               class="font-medium text-azul hover:underline print:no-underline">#{{ $mov['asiento'] }}</a>
                                        </td>
                                        <td class="px-5 py-3">
                                            <span class="block">{{ $mov['numerodocumento'] }}</span>
                                            <span class="block text-sm text-tinta-suave">{{ $mov['tipodocumento'] }}</span>
                                        </td>
                                        <td class="px-5 py-3">{{ $mov['concepto'] }}</td>
                                        <td class="px-5 py-3 text-right">{{ $mov['cargo'] > 0 ? $dinero($mov['cargo']) : '' }}</td>
                                        <td class="px-5 py-3 text-right">{{ $mov['abono'] > 0 ? $dinero($mov['abono']) : '' }}</td>
                                        <td class="px-5 py-3 text-right font-medium {{ $tono($mov['saldo_corrido']) }}">{{ $dinero($mov['saldo_corrido']) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="px-5 py-6 text-center text-tinta-suave">
                                            Sin movimientos en el período.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                            <tfoot class="border-t border-linea bg-azul-100/50">
                                <tr class="font-semibold text-azul">
                                    <th scope="row" colspan="4" class="px-5 py-3.5 text-left">
                                        Sumas del período y saldo {{ $folio['saldo_final'] < 0 ? 'contrario a su naturaleza' : ($esDeudora ? 'deudor' : 'acreedor') }}
                                    </th>
                                    <td class="px-5 py-3.5 text-right">{{ $dinero($folio['total_cargos']) }}</td>
                                    <td class="px-5 py-3.5 text-right">{{ $dinero($folio['total_abonos']) }}</td>
                                    <td class="px-5 py-3.5 text-right {{ $tono($folio['saldo_final']) }}">{{ $dinero($folio['saldo_final']) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </article>
            @empty
                <div class="rounded-marca border border-linea bg-blanco px-5 py-12 text-center">
                    <p class="font-medium text-azul">No hay cuentas para los filtros elegidos.</p>
                    <p class="mt-1 text-[15px] text-tinta-suave">Amplía el rango de fechas o desmarca «Solo cuentas con saldo o movimientos».</p>
                    @if ($hayFiltros)
                        <a href="{{ url()->current() }}" class="btn btn-secundario mt-4">
                            <x-icono nombre="cerrar" class="size-4" />
                            Quitar filtro
                        </a>
                    @endif
                </div>
            @endforelse
        </div>
    </div>

    <script src="{{ asset('js/admin/libro-mayor.js') }}" defer></script>
@endsection
