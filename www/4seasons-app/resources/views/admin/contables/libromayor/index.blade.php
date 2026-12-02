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

    <div id="libro-mayor" class="mx-auto max-w-7xl px-4 pt-6 pb-24 sm:px-6 lg:px-8 print:max-w-none print:p-0 print:[page:libro-mayor] print:[-webkit-print-color-adjust:exact] print:[print-color-adjust:exact]">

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

        {{-- Mayorización de cada cuenta en formato de Cuenta T (mismo esquema que el detalle del catálogo) --}}
        <div id="lm-folios" class="mt-8 grid grid-cols-1 items-start gap-6 {{ $cuentaFiltrada ? '' : 'lg:grid-cols-2' }} print:grid-cols-1 print:gap-6">
            @forelse ($mayor['folios'] as $folio)
                @php
                    $esDeudora = $folio['tiposaldo'] === 'Deudor';
                    $idCuerpo = 'lm-cuerpo-' . $folio['id'];
                    $numMovs = $folio['movimientos']->count();
                    $rutaCuenta = route($prefijoPartidas . '.cuentas.show', $folio['id']);
                    $saldoApertura = (float) $folio['saldo_apertura'];
                    $saldoFinal = (float) $folio['saldo_final'];
                    $contrarioANaturaleza = $saldoFinal < 0;

                    // El saldo de apertura va del lado de la naturaleza; si es negativo, del lado contrario
                    $aperturaEnDebe = $saldoApertura >= 0 ? $esDeudora : ! $esDeudora;
                    $montoApertura = abs($saldoApertura);

                    $ladoDebe = collect();
                    $ladoHaber = collect();

                    if ($montoApertura >= 0.01) {
                        ($aperturaEnDebe ? $ladoDebe : $ladoHaber)->push(['inicial' => true, 'monto' => $montoApertura]);
                    }

                    foreach ($folio['movimientos'] as $mov) {
                        if ($mov['cargo'] > 0) {
                            $ladoDebe->push(['inicial' => false, 'mov' => $mov, 'monto' => (float) $mov['cargo']]);
                        }
                        if ($mov['abono'] > 0) {
                            $ladoHaber->push(['inicial' => false, 'mov' => $mov, 'monto' => (float) $mov['abono']]);
                        }
                    }

                    $renglones = max($ladoDebe->count(), $ladoHaber->count(), 1);

                    $sumaDebe = round($folio['total_cargos'] + ($aperturaEnDebe ? $montoApertura : 0), 2);
                    $sumaHaber = round($folio['total_abonos'] + ($aperturaEnDebe ? 0 : $montoApertura), 2);
                    $diferenciaFolio = round($sumaDebe - $sumaHaber, 2);
                    $tonoSaldo = $contrarioANaturaleza ? 'text-peligro' : 'text-azul';

                    // Texto buscable de un renglón de la T (partida, fecha, documento y concepto)
                    $textoBuscable = fn (?array $lado): string => $lado && ! $lado['inicial']
                        ? '#' . $lado['mov']['asiento'] . ' ' . $lado['mov']['fecha'] . ' ' . $lado['mov']['numerodocumento'] . ' ' . $lado['mov']['concepto']
                        : '';
                @endphp

                <article data-lm-folio
                         data-buscar="{{ \Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii($folio['codigo'] . ' ' . $folio['cuenta'] . ' ' . $folio['tipocuenta'])) }}"
                         aria-labelledby="lm-titulo-{{ $folio['id'] }}"
                         class="rounded-marca-lg border border-linea bg-blanco p-5 transition hover:border-aqua sm:p-6 print:break-inside-avoid print:p-4">

                    {{-- Barra de la cuenta: naturaleza, saldo y acciones --}}
                    <div class="flex flex-wrap items-center justify-between gap-2 print:hidden">
                        <p class="min-w-0 text-xs text-tinta-suave">
                            {{ $folio['tipocuenta'] }} · Naturaleza {{ \Illuminate\Support\Str::lower($folio['tiposaldo']) }}
                            @if ($folio['es_reguladora'])
                                · <span class="font-medium text-azul">Cuenta reguladora</span>
                            @endif
                            · {{ $numMovs }} {{ $numMovs === 1 ? 'movimiento' : 'movimientos' }}
                        </p>

                        <div class="flex items-center gap-2">
                            <a href="{{ $rutaCuenta }}" class="btn btn-fantasma btn-chico">
                                Ver cuenta
                            </a>
                            <button type="button" data-lm-alternar
                                    aria-expanded="true" aria-controls="{{ $idCuerpo }}"
                                    class="btn btn-secundario btn-chico">
                                <span data-lm-texto>Ocultar</span>
                                <span class="sr-only">cuenta T de {{ $folio['cuenta'] }}</span>
                            </button>
                        </div>
                    </div>

                    <div class="mt-4 overflow-x-auto print:mt-0 print:overflow-visible">
                        <div class="min-w-[26rem]">
                            {{-- Trazo horizontal de la T: código y nombre de la cuenta --}}
                            <div class="border-b-2 border-azul pb-3 text-center">
                                <p class="text-sm text-tinta-suave tabular-nums">{{ $folio['codigo'] }}</p>
                                <h2 id="lm-titulo-{{ $folio['id'] }}" class="text-base font-semibold sm:text-lg text-azul">
                                    {{ $folio['cuenta'] }}
                                </h2>
                                <p class="mt-0.5 text-xs text-tinta-suave tabular-nums">
                                    Saldo al {{ $corte }}:
                                    <span class="font-semibold {{ $tonoSaldo }}">{{ $dinero($saldoFinal) }}</span>
                                </p>
                            </div>

                            <div id="{{ $idCuerpo }}" data-lm-cuerpo>
                                <table class="w-full border-collapse text-left text-sm">
                                    <caption class="sr-only">Cuenta T de {{ $folio['cuenta'] }}</caption>
                                    <thead class="text-sm text-tinta-suave">
                                        <tr>
                                            <th scope="col" colspan="2" class="w-1/2 border-r-2 border-azul px-3 py-3 text-center font-medium">Debe</th>
                                            <th scope="col" colspan="2" class="w-1/2 px-3 py-3 text-center font-medium">Haber</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @for ($i = 0; $i < $renglones; $i++)
                                            @php($izq = $ladoDebe->get($i))
                                            @php($der = $ladoHaber->get($i))
                                            @php($buscarFila = trim($textoBuscable($izq) . ' ' . $textoBuscable($der)))
                                            <tr @if ($buscarFila !== '') data-lm-movimiento data-buscar="{{ \Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii($buscarFila)) }}" @endif>
                                                {{-- Debe --}}
                                                <td class="px-3 py-2">
                                                    @if ($izq)
                                                        @if ($izq['inicial'])
                                                            <span class="text-tinta-suave italic">Saldo inicial</span>
                                                            <span class="block text-xs text-tinta-suave tabular-nums">{{ $inicio }}</span>
                                                        @else
                                                            <a href="{{ route($prefijoPartidas . '.partidas.show', $izq['mov']['partida_id']) }}"
                                                               title="{{ $izq['mov']['numerodocumento'] }} · {{ $izq['mov']['concepto'] }}"
                                                               class="font-medium text-azul hover:underline">
                                                                Partida #{{ $izq['mov']['asiento'] }}
                                                            </a>
                                                            <span class="block text-xs text-tinta-suave tabular-nums">{{ $izq['mov']['fecha'] }}</span>
                                                        @endif
                                                    @elseif ($i === 0 && $ladoDebe->isEmpty())
                                                        <span class="text-sm text-tinta-suave">Sin cargos en el período</span>
                                                    @endif
                                                </td>
                                                <td class="border-r-2 border-azul px-3 py-2 whitespace-nowrap text-right tabular-nums">
                                                    {{ $izq ? $dinero($izq['monto']) : '' }}
                                                </td>

                                                {{-- Haber --}}
                                                <td class="px-3 py-2">
                                                    @if ($der)
                                                        @if ($der['inicial'])
                                                            <span class="text-tinta-suave italic">Saldo inicial</span>
                                                            <span class="block text-xs text-tinta-suave tabular-nums">{{ $inicio }}</span>
                                                        @else
                                                            <a href="{{ route($prefijoPartidas . '.partidas.show', $der['mov']['partida_id']) }}"
                                                               title="{{ $der['mov']['numerodocumento'] }} · {{ $der['mov']['concepto'] }}"
                                                               class="font-medium text-azul hover:underline">
                                                                Partida #{{ $der['mov']['asiento'] }}
                                                            </a>
                                                            <span class="block text-xs text-tinta-suave tabular-nums">{{ $der['mov']['fecha'] }}</span>
                                                        @endif
                                                    @elseif ($i === 0 && $ladoHaber->isEmpty())
                                                        <span class="text-sm text-tinta-suave">Sin abonos en el período</span>
                                                    @endif
                                                </td>
                                                <td class="px-3 py-2 whitespace-nowrap text-right tabular-nums">
                                                    {{ $der ? $dinero($der['monto']) : '' }}
                                                </td>
                                            </tr>
                                        @endfor
                                    </tbody>
                                    <tfoot>
                                        {{-- Sumas de cada lado --}}
                                        <tr class="border-t border-linea">
                                            <th scope="row" class="px-3 py-3 font-medium text-tinta-suave">Sumas</th>
                                            <td class="border-r-2 border-azul px-3 py-3 text-right font-semibold text-azul tabular-nums">{{ $dinero($sumaDebe) }}</td>
                                            <th scope="row" class="px-3 py-3 font-medium text-tinta-suave">Sumas</th>
                                            <td class="px-3 py-3 text-right font-semibold text-azul tabular-nums">{{ $dinero($sumaHaber) }}</td>
                                        </tr>

                                        {{-- Saldo --}}
                                        <tr class="border-t-2 border-azul bg-neutro/60">
                                            @if ($diferenciaFolio > 0)
                                                <th scope="row" class="px-3 py-3 font-semibold {{ $tonoSaldo }}">Saldo deudor</th>
                                                <td class="border-r-2 border-azul px-3 py-3 text-right font-semibold tabular-nums {{ $tonoSaldo }}">{{ $dinero($diferenciaFolio) }}</td>
                                                <td class="px-3 py-3"></td>
                                                <td class="px-3 py-3"></td>
                                            @elseif ($diferenciaFolio < 0)
                                                <td class="px-3 py-3"></td>
                                                <td class="border-r-2 border-azul px-3 py-3"></td>
                                                <th scope="row" class="px-3 py-3 font-semibold {{ $tonoSaldo }}">Saldo acreedor</th>
                                                <td class="px-3 py-3 text-right font-semibold tabular-nums {{ $tonoSaldo }}">{{ $dinero(abs($diferenciaFolio)) }}</td>
                                            @else
                                                <th scope="row" colspan="4" class="px-3 py-3 text-center font-medium text-tinta-suave">
                                                    Cuenta saldada ($0.00)
                                                </th>
                                            @endif
                                        </tr>
                                    </tfoot>
                                </table>

                                @if ($contrarioANaturaleza)
                                    <p class="mt-3 flex items-start gap-2 text-sm text-peligro">
                                        <x-icono nombre="alerta" class="mt-0.5 size-4 shrink-0" />
                                        Saldo contrario a su naturaleza {{ \Illuminate\Support\Str::lower($folio['tiposaldo']) }}.
                                    </p>
                                @endif
                            </div>
                        </div>
                    </div>
                </article>
            @empty
                <div class="rounded-marca-lg border border-linea bg-blanco px-5 py-12 text-center">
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