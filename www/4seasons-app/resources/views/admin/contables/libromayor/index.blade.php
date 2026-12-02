@extends('layouts.app')

@section('title', '4Seasons | Libro mayor')

@section('content')
    @php
        $nombreEmpresa = $empresa->nombre ?? '4Seasons';
        $prefijoPartidas = auth()->check() && in_array(auth()->user()->role->value, ['admin', 'contador']) ? 'admin' : 'public';

        $fmt = fn (string $f) => \Illuminate\Support\Carbon::parse($f)->format('d/m/Y');
        $inicio = $fmt($mayor['fecha_inicio']);
        $corte = $fmt($mayor['fecha_corte']);

        $dinero = fn (float|int $v): string => ($v < 0 ? '-$' : '$') . number_format(abs($v), 2);
        $tono = fn (float|int $v): string => $v < 0 ? 'text-peligro' : '';

        $urlExcel = route('public.libro-mayor.excel', request()->query());
        $urlCsv = route('public.libro-mayor.csv', request()->query());

        $hayFiltros = request()->hasAny(['cuenta_id', 'fecha_inicio', 'fecha_corte', 'solo_actividad']);
        $diferencia = round($mayor['total_cargos'] - $mayor['total_abonos'], 2);
        $cuentaFiltrada = $mayor['cuenta_id'] !== null;
    @endphp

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
                <p class="font-semibold">Libro mayor · Esquema de Cuentas T</p>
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
                    {{ $nombreEmpresa }}: esquema de mayor en formato de Cuentas T (Debe y Haber) en orden cronológico, en dólares (USD).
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
                Por defecto se muestra el mes actual. El saldo de apertura se ubica del lado de la naturaleza de cada cuenta (Debe si es deudora, Haber si es acreedora).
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
                <p>No hay movimientos en este rango. Las Cuentas T solo muestran los saldos de apertura.</p>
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

        {{-- Esquemas de mayor en formato de Cuentas T --}}
        <div id="lm-folios" class="mt-8 grid grid-cols-1 gap-8 {{ $cuentaFiltrada ? '' : 'xl:grid-cols-2' }} print:grid-cols-1 print:gap-6">
            @forelse ($mayor['folios'] as $folio)
                @php
                    $esDeudora = $folio['tiposaldo'] === 'Deudor';
                    $idCuerpo = 'lm-cuerpo-' . $folio['id'];
                    $numMovs = $folio['movimientos']->count();

                    // Separar movimientos por lado de la T (Cargos a la izquierda, Abonos a la derecha)
                    $cargos = $folio['movimientos']->filter(fn ($m) => $m['cargo'] > 0)->values();
                    $abonos = $folio['movimientos']->filter(fn ($m) => $m['abono'] > 0)->values();

                    // Apertura según naturaleza de la cuenta
                    $aperturaDebe = $esDeudora ? (float) $folio['saldo_apertura'] : 0.0;
                    $aperturaHaber = !$esDeudora ? (float) $folio['saldo_apertura'] : 0.0;

                    // Movimiento acumulado incluyendo apertura
                    $movDebeTotal = round($aperturaDebe + $folio['total_cargos'], 2);
                    $movHaberTotal = round($aperturaHaber + $folio['total_abonos'], 2);

                    // Saldo final se coloca debajo de la columna mayor (como en contabilidad clásica)
                    $saldoDeudorFinal = $movDebeTotal >= $movHaberTotal ? round($movDebeTotal - $movHaberTotal, 2) : 0.0;
                    $saldoAcreedorFinal = $movHaberTotal > $movDebeTotal ? round($movHaberTotal - $movDebeTotal, 2) : 0.0;
                @endphp

                <article data-lm-folio
                         data-buscar="{{ \Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii($folio['codigo'] . ' ' . $folio['cuenta'] . ' ' . $folio['tipocuenta'])) }}"
                         aria-labelledby="lm-titulo-{{ $folio['id'] }}"
                         class="flex flex-col overflow-hidden rounded-marca border border-linea bg-blanco shadow-2xs transition hover:border-aqua print:block print:break-inside-avoid print:shadow-none">

                    {{-- Barra superior de la Cuenta T (trazo horizontal superior de la T) --}}
                    <header class="flex flex-wrap items-center justify-between gap-3 border-b-[3px] border-azul bg-neutro/50 px-5 py-3.5">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded bg-azul px-2 py-0.5 font-mono text-xs font-semibold text-blanco tabular-nums">
                                    {{ $folio['codigo'] }}
                                </span>
                                <h2 id="lm-titulo-{{ $folio['id'] }}" class="text-base font-bold text-azul sm:text-lg">
                                    {{ $folio['cuenta'] }}
                                </h2>
                            </div>
                            <p class="mt-1 text-xs text-tinta-suave">
                                {{ $folio['tipocuenta'] }} · Naturaleza {{ \Illuminate\Support\Str::lower($folio['tiposaldo']) }}
                                @if ($folio['es_reguladora'])
                                    · <span class="font-medium text-azul">Cuenta reguladora</span>
                                @endif
                                · {{ $numMovs }} {{ $numMovs === 1 ? 'asiento' : 'asientos' }}
                            </p>
                        </div>

                        <div class="flex items-center gap-3">
                            <div class="text-right tabular-nums">
                                <span class="block text-[11px] font-medium text-tinta-suave">Saldo al {{ $corte }}</span>
                                <span class="text-base font-bold {{ $folio['saldo_final'] < 0 ? 'text-peligro' : 'text-azul' }}">
                                    {{ $dinero($folio['saldo_final']) }}
                                </span>
                            </div>

                            <button type="button" data-lm-alternar
                                    aria-expanded="true" aria-controls="{{ $idCuerpo }}"
                                    class="btn btn-fantasma btn-chico print:hidden">
                                <span data-lm-texto>Ocultar</span>
                                <span class="sr-only">cuenta T de {{ $folio['cuenta'] }}</span>
                            </button>
                        </div>
                    </header>

                    {{-- Cuerpo de la Cuenta T: Dos columnas divididas por el trazo vertical central --}}
                    <div id="{{ $idCuerpo }}" data-lm-cuerpo class="flex flex-1 flex-col print:block">

                        {{-- Cabeceras DEBE | HABER --}}
                        <div class="grid grid-cols-1 border-b border-linea bg-blanco text-xs font-bold tracking-wider text-azul uppercase md:grid-cols-2">
                            <div class="flex items-center justify-between border-b border-linea px-4 py-2 md:border-r-2 md:border-b-0 md:border-azul">
                                <span>DEBE (Cargos)</span>
                                <span class="text-[11px] font-normal text-tinta-suave normal-case">Partida / Fecha · Monto</span>
                            </div>
                            <div class="flex items-center justify-between px-4 py-2">
                                <span>HABER (Abonos)</span>
                                <span class="text-[11px] font-normal text-tinta-suave normal-case">Partida / Fecha · Monto</span>
                            </div>
                        </div>

                        {{-- Filas enfrentadas de la T (Izquierda = Debe, Derecha = Haber) --}}
                        <div class="grid flex-1 grid-cols-1 divide-y divide-linea md:grid-cols-2 md:divide-y-0">

                            {{-- LADO IZQUIERDO: DEBE (CARGOS) --}}
                            <div class="flex flex-col justify-between md:border-r-2 md:border-azul">
                                <div class="divide-y divide-linea/70">
                                    {{-- Saldo inicial si la cuenta es Deudora --}}
                                    @if ($esDeudora && abs($aperturaDebe) >= 0.01)
                                        <div class="flex items-start justify-between gap-2 bg-neutro/60 px-4 py-2 text-xs">
                                            <div>
                                                <span class="font-semibold text-azul">Saldo inicial</span>
                                                <span class="block text-[11px] text-tinta-suave">Al {{ $inicio }}</span>
                                            </div>
                                            <span class="font-semibold tabular-nums {{ $tono($aperturaDebe) ?: 'text-azul' }}">
                                                {{ $dinero($aperturaDebe) }}
                                            </span>
                                        </div>
                                    @endif

                                    @forelse ($cargos as $mov)
                                        <div data-lm-movimiento class="group flex items-start justify-between gap-2 px-4 py-2.5 text-sm transition hover:bg-aqua-100/20">
                                            <div class="min-w-0 pr-2">
                                                <div class="flex flex-wrap items-center gap-1.5 text-xs">
                                                    <a href="{{ route($prefijoPartidas . '.partidas.show', $mov['partida_id']) }}"
                                                       class="rounded bg-azul-100/70 px-1.5 py-0.5 font-mono font-semibold text-azul hover:bg-aqua hover:text-azul-900 print:no-underline">
                                                        #{{ $mov['asiento'] }}
                                                    </a>
                                                    <span class="text-tinta-suave tabular-nums">{{ $mov['fecha'] }}</span>
                                                    <span class="text-[11px] text-tinta-suave">· {{ $mov['numerodocumento'] }}</span>
                                                </div>
                                                <p class="mt-0.5 line-clamp-2 text-xs leading-snug text-tinta-suave group-hover:text-azul" title="{{ $mov['concepto'] }}">
                                                    {{ $mov['concepto'] }}
                                                </p>
                                            </div>
                                            <span class="shrink-0 font-medium text-azul tabular-nums">
                                                {{ $dinero($mov['cargo']) }}
                                            </span>
                                        </div>
                                    @empty
                                        @if (!($esDeudora && abs($aperturaDebe) >= 0.01))
                                            <div class="px-4 py-6 text-center text-xs text-tinta-suave/80">
                                                Sin cargos en el período
                                            </div>
                                        @endif
                                    @endforelse
                                </div>

                                {{-- Suma de Movimiento Deudor --}}
                                <div class="mt-auto border-t border-linea bg-neutro/40 px-4 py-2">
                                    <div class="flex items-center justify-between text-xs tabular-nums">
                                        <span class="font-medium text-tinta-suave">Movimiento deudor:</span>
                                        <span class="font-semibold text-azul">{{ $dinero($movDebeTotal) }}</span>
                                    </div>
                                </div>
                            </div>

                            {{-- LADO DERECHO: HABER (ABONOS) --}}
                            <div class="flex flex-col justify-between">
                                <div class="divide-y divide-linea/70">
                                    {{-- Saldo inicial si la cuenta es Acreedora --}}
                                    @if (!$esDeudora && abs($aperturaHaber) >= 0.01)
                                        <div class="flex items-start justify-between gap-2 bg-neutro/60 px-4 py-2 text-xs">
                                            <div>
                                                <span class="font-semibold text-azul">Saldo inicial</span>
                                                <span class="block text-[11px] text-tinta-suave">Al {{ $inicio }}</span>
                                            </div>
                                            <span class="font-semibold tabular-nums {{ $tono($aperturaHaber) ?: 'text-azul' }}">
                                                {{ $dinero($aperturaHaber) }}
                                            </span>
                                        </div>
                                    @endif

                                    @forelse ($abonos as $mov)
                                        <div data-lm-movimiento class="group flex items-start justify-between gap-2 px-4 py-2.5 text-sm transition hover:bg-aqua-100/20">
                                            <div class="min-w-0 pr-2">
                                                <div class="flex flex-wrap items-center gap-1.5 text-xs">
                                                    <a href="{{ route($prefijoPartidas . '.partidas.show', $mov['partida_id']) }}"
                                                       class="rounded bg-azul-100/70 px-1.5 py-0.5 font-mono font-semibold text-azul hover:bg-aqua hover:text-azul-900 print:no-underline">
                                                        #{{ $mov['asiento'] }}
                                                    </a>
                                                    <span class="text-tinta-suave tabular-nums">{{ $mov['fecha'] }}</span>
                                                    <span class="text-[11px] text-tinta-suave">· {{ $mov['numerodocumento'] }}</span>
                                                </div>
                                                <p class="mt-0.5 line-clamp-2 text-xs leading-snug text-tinta-suave group-hover:text-azul" title="{{ $mov['concepto'] }}">
                                                    {{ $mov['concepto'] }}
                                                </p>
                                            </div>
                                            <span class="shrink-0 font-medium text-azul tabular-nums">
                                                {{ $dinero($mov['abono']) }}
                                            </span>
                                        </div>
                                    @empty
                                        @if (!(!$esDeudora && abs($aperturaHaber) >= 0.01))
                                            <div class="px-4 py-6 text-center text-xs text-tinta-suave/80">
                                                Sin abonos en el período
                                            </div>
                                        @endif
                                    @endforelse
                                </div>

                                {{-- Suma de Movimiento Acreedor --}}
                                <div class="mt-auto border-t border-linea bg-neutro/40 px-4 py-2">
                                    <div class="flex items-center justify-between text-xs tabular-nums">
                                        <span class="font-medium text-tinta-suave">Movimiento acreedor:</span>
                                        <span class="font-semibold text-azul">{{ $dinero($movHaberTotal) }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Pie de la Cuenta T: Doble línea contable y Saldo Final en el lado correspondiente --}}
                        <footer class="grid grid-cols-1 border-t-2 border-azul bg-aqua-100/50 text-xs font-bold text-azul tabular-nums md:grid-cols-2">
                            <div class="flex items-center justify-between border-b border-linea px-4 py-2.5 md:border-r-2 md:border-b-0 md:border-azul">
                                @if ($saldoDeudorFinal > 0 || ($saldoAcreedorFinal == 0 && $esDeudora))
                                    <span>SALDO DEUDOR</span>
                                    <span class="border-b-4 border-double border-azul text-sm">{{ $dinero($saldoDeudorFinal) }}</span>
                                @else
                                    <span class="font-normal text-tinta-suave">—</span>
                                    <span></span>
                                @endif
                            </div>

                            <div class="flex items-center justify-between px-4 py-2.5">
                                @if ($saldoAcreedorFinal > 0 || ($saldoDeudorFinal == 0 && !$esDeudora))
                                    <span>SALDO ACREEDOR</span>
                                    <span class="border-b-4 border-double border-azul text-sm">{{ $dinero($saldoAcreedorFinal) }}</span>
                                @else
                                    <span class="font-normal text-tinta-suave">—</span>
                                    <span></span>
                                @endif
                            </div>
                        </footer>
                    </div>
                </article>
            @empty
                <div class="col-span-full rounded-marca border border-linea bg-blanco px-5 py-12 text-center">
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