@extends('layouts.app')

@section('title', '4Seasons | Estados financieros')

@section('content')
    @php
        $res = $estados['resultados'];
        $pat = $estados['patrimonio'];
        $bal = $estados['balance'];
        $flu = $estados['flujos'];

        $prefijoRuta = request()->routeIs('public.*') ? 'public' : 'admin';
        $nombreEmpresa = $empresa->nombre ?? '4Seasons';

        $fmt = fn (string $f) => \Illuminate\Support\Carbon::parse($f)->format('d/m/Y');
        $inicio = $fmt($estados['fecha_inicio']);
        $corte = $fmt($estados['fecha_corte']);

        // Montos: negativos con signo, egresos entre paréntesis
        $dinero = fn (float|int $v): string => ($v < 0 ? '-$' : '$') . number_format(abs($v), 2);
        $egreso = fn (float|int $v): string => '($' . number_format(abs($v), 2) . ')';
        $tono = fn (float|int $v): string => $v < 0 ? 'text-peligro' : '';

        $parametrosExport = ['fecha_inicio' => $estados['fecha_inicio'], 'fecha_corte' => $estados['fecha_corte']];
        $urlExcel = route($prefijoRuta . '.estados-financieros.excel', $parametrosExport + ['estado' => 'todos']);
        $urlCsv = route($prefijoRuta . '.estados-financieros.csv', $parametrosExport + ['estado' => 'todos']);

        $pestanas = [
            'todos' => 'Los 4 estados',
            'resultados' => 'Resultados',
            'patrimonio' => 'Cambios en el patrimonio',
            'balance' => 'Situación financiera',
            'flujos' => 'Flujos de efectivo',
        ];
    @endphp

    <link rel="stylesheet" href="{{ asset('css/admin/estados-financieros.css') }}">

    <div class="mx-auto max-w-6xl px-4 pt-6 pb-24 sm:px-6 lg:px-8">

        {{-- Encabezado institucional exclusivo para impresión / PDF --}}
        <div class="mb-6 hidden items-center justify-between border-b-2 border-azul pb-4 print:flex">
            <div class="flex items-center gap-4">
                <img src="{{ asset('images/marca/4seasons-logo.svg') }}" alt="4Seasons" class="logo-print h-12 w-auto" />
                <div>
                    <h2 class="text-xl font-bold text-azul">{{ $nombreEmpresa }}</h2>
                    <p class="text-xs text-tinta-suave">
                        {{ $empresa->giro ?? 'Comercialización de prendas de vestir y accesorios' }}
                    </p>
                </div>
            </div>
            <div class="text-right text-xs text-azul">
                <p class="font-semibold">Estados financieros básicos</p>
                <p>Período: <strong>{{ $inicio }}</strong> al <strong>{{ $corte }}</strong></p>
                <p>Moneda: dólares (USD)</p>
            </div>
        </div>

        {{-- Encabezado en pantalla --}}
        <div class="mt-4 flex flex-wrap items-end justify-between gap-x-8 gap-y-5 border-b border-linea pb-8 print:hidden">
            <div class="min-w-0 max-w-2xl">
                <h1 class="text-3xl leading-tight font-semibold tracking-[-0.02em] text-azul sm:text-4xl">
                    Estados financieros
                </h1>
                <p class="mt-2 text-[15px] leading-relaxed text-tinta-suave">
                    {{ $nombreEmpresa }}: resultados, patrimonio, situación financiera y flujos de efectivo, con cifras en dólares (USD).
                </p>
            </div>

            <div class="flex flex-wrap gap-3">
                <a id="btn-export-excel" href="{{ $urlExcel }}" data-base-url="{{ $urlExcel }}" class="btn btn-secundario">
                    <x-icono nombre="flecha-abajo" class="size-5" />
                    Excel
                </a>
                <a id="btn-export-csv" href="{{ $urlCsv }}" data-base-url="{{ $urlCsv }}" class="btn btn-secundario">
                    <x-icono nombre="flecha-abajo" class="size-5" />
                    CSV
                </a>
                <button type="button" onclick="window.print()" class="btn btn-secundario">
                    <x-icono nombre="imprimir" class="size-5" />
                    Imprimir / PDF
                </button>
            </div>
        </div>

        {{-- Filtro por rango de fechas --}}
        <form method="GET" action="{{ url()->current() }}" aria-labelledby="titulo-filtro-periodo"
              class="mt-8 rounded-marca-lg border border-linea bg-blanco p-5 sm:p-6 print:hidden">
            <h2 id="titulo-filtro-periodo" class="text-base font-semibold text-azul">Período</h2>
            <p class="mt-1 text-sm text-tinta-suave">
                Resultados, patrimonio y flujos cubren el rango elegido; la situación financiera muestra los saldos acumulados a la fecha de corte.
            </p>

            <div class="mt-4 flex flex-wrap items-end gap-3">
                <div class="w-full sm:w-48">
                    <label for="fecha_inicio" class="etiqueta">Desde</label>
                    <input type="date" id="fecha_inicio" name="fecha_inicio"
                           value="{{ $estados['fecha_inicio'] }}"
                           max="{{ $estados['fecha_corte'] }}"
                           class="campo tabular-nums" />
                </div>

                <div class="w-full sm:w-48">
                    <label for="fecha_corte" class="etiqueta">Hasta (corte)</label>
                    <input type="date" id="fecha_corte" name="fecha_corte"
                           value="{{ $estados['fecha_corte'] }}"
                           min="{{ $estados['fecha_inicio'] }}"
                           class="campo tabular-nums" />
                </div>

                <button type="submit" class="btn btn-primario">Aplicar filtro</button>
            </div>
        </form>

        <p role="status" class="mt-4 text-[15px] text-tinta-suave print:hidden">
            {{ $estados['total_partidas'] }} {{ $estados['total_partidas'] === 1 ? 'partida' : 'partidas' }}
            del {{ $inicio }} al {{ $corte }}
        </p>

        @if ($estados['total_partidas'] === 0)
            <div role="alert" class="aviso mt-4 bg-aviso-100 text-aviso print:hidden">
                <x-icono nombre="alerta" class="mt-0.5 size-5" />
                <p>No hay partidas en este rango. Los estados solo muestran los saldos iniciales del catálogo.</p>
            </div>
        @endif

        {{-- Indicadores del período --}}
        <div class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div class="rounded-marca border border-linea bg-blanco p-5">
                <p class="text-sm text-tinta-suave">{{ $res['resultado_periodo'] >= 0 ? 'Utilidad del período' : 'Pérdida del período' }}</p>
                <p class="mt-1 text-2xl font-semibold tabular-nums {{ $res['resultado_periodo'] < 0 ? 'text-peligro' : 'text-exito' }}">
                    {{ $dinero($res['resultado_periodo']) }}
                </p>
            </div>

            <div class="rounded-marca border border-linea bg-blanco p-5">
                <p class="text-sm text-tinta-suave">Total activos al cierre</p>
                <p class="mt-1 text-2xl font-semibold tabular-nums text-azul">{{ $dinero($bal['total_activo']) }}</p>
            </div>

            <div class="rounded-marca border border-linea bg-blanco p-5">
                <p class="text-sm text-tinta-suave">Patrimonio neto final</p>
                <p class="mt-1 text-2xl font-semibold tabular-nums text-azul">{{ $dinero($pat['patrimonio_final']) }}</p>
            </div>

            <div class="rounded-marca border border-linea bg-blanco p-5">
                <p class="text-sm text-tinta-suave">Efectivo al cierre</p>
                <p class="mt-1 text-2xl font-semibold tabular-nums text-azul">{{ $dinero($flu['efectivo_final']) }}</p>
            </div>
        </div>

        {{-- Selector de estado --}}
        <div role="tablist" aria-label="Estado financiero a mostrar"
             class="mt-8 flex flex-wrap gap-2 border-b border-linea pb-4 print:hidden">
            @foreach ($pestanas as $clave => $texto)
                <button type="button" role="tab" data-ef-tab="{{ $clave }}"
                        aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                        class="ef-tab-btn btn btn-chico border border-linea bg-blanco text-azul hover:border-azul aria-selected:border-azul aria-selected:bg-azul aria-selected:text-blanco">
                    {{ $texto }}
                </button>
            @endforeach
        </div>

        <div class="mt-6 space-y-6">

            {{-- ESTADO DE RESULTADOS --}}
            <article data-ef-panel="resultados" aria-labelledby="titulo-resultados"
                     class="overflow-hidden rounded-marca border border-linea bg-blanco">
                <header class="border-b border-linea px-5 py-4">
                    <h2 id="titulo-resultados" class="text-lg font-semibold text-azul">Estado de resultados integral</h2>
                    <p class="mt-1 text-[15px] text-tinta-suave tabular-nums">Del {{ $inicio }} al {{ $corte }} (USD)</p>
                </header>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-[32rem] border-collapse text-left text-[15px] tabular-nums">
                        <caption class="sr-only">Estado de resultados del {{ $inicio }} al {{ $corte }}</caption>
                        <tbody class="divide-y divide-linea">
                            <tr class="bg-neutro/60">
                                <th scope="colgroup" colspan="3" class="px-5 py-2.5 text-sm font-semibold text-azul">Ventas</th>
                            </tr>
                            @foreach ($res['ventas'] as $cuenta)
                                <tr>
                                    <td class="w-28 px-5 py-3 whitespace-nowrap text-tinta-suave">{{ $cuenta['codigo'] }}</td>
                                    <td class="px-5 py-3">{{ $cuenta['cuenta'] }}</td>
                                    <td class="px-5 py-3 text-right">{{ $dinero($cuenta['movimiento_periodo']) }}</td>
                                </tr>
                            @endforeach
                            <tr class="font-semibold text-azul">
                                <th scope="row" colspan="2" class="px-5 py-3 text-left">Total ventas</th>
                                <td class="px-5 py-3 text-right">{{ $dinero($res['total_ventas']) }}</td>
                            </tr>

                            <tr class="bg-neutro/60">
                                <th scope="colgroup" colspan="3" class="px-5 py-2.5 text-sm font-semibold text-azul">(-) Costo de ventas</th>
                            </tr>
                            @foreach ($res['costos'] as $cuenta)
                                <tr>
                                    <td class="px-5 py-3 whitespace-nowrap text-tinta-suave">{{ $cuenta['codigo'] }}</td>
                                    <td class="px-5 py-3">{{ $cuenta['cuenta'] }}</td>
                                    <td class="px-5 py-3 text-right">{{ $egreso($cuenta['movimiento_periodo']) }}</td>
                                </tr>
                            @endforeach

                            <tr class="bg-azul-100/50 font-semibold text-azul">
                                <th scope="row" colspan="2" class="px-5 py-3 text-left">Utilidad bruta en ventas</th>
                                <td class="px-5 py-3 text-right {{ $tono($res['utilidad_bruta']) }}">{{ $dinero($res['utilidad_bruta']) }}</td>
                            </tr>

                            <tr class="bg-neutro/60">
                                <th scope="colgroup" colspan="3" class="px-5 py-2.5 text-sm font-semibold text-azul">(-) Gastos de operación</th>
                            </tr>
                            @foreach ($res['gastos'] as $cuenta)
                                <tr>
                                    <td class="px-5 py-3 whitespace-nowrap text-tinta-suave">{{ $cuenta['codigo'] }}</td>
                                    <td class="px-5 py-3">{{ $cuenta['cuenta'] }}</td>
                                    <td class="px-5 py-3 text-right">{{ $egreso($cuenta['movimiento_periodo']) }}</td>
                                </tr>
                            @endforeach
                            <tr class="font-semibold text-azul">
                                <th scope="row" colspan="2" class="px-5 py-3 text-left">Total gastos</th>
                                <td class="px-5 py-3 text-right">{{ $egreso($res['total_gastos']) }}</td>
                            </tr>

                            <tr class="font-semibold text-azul">
                                <th scope="row" colspan="2" class="px-5 py-3 text-left">Utilidad (pérdida) antes de reserva e impuestos</th>
                                <td class="px-5 py-3 text-right {{ $tono($res['utilidad_antes_impuestos']) }}">{{ $dinero($res['utilidad_antes_impuestos']) }}</td>
                            </tr>
                            <tr>
                                <th scope="row" colspan="2" class="px-5 py-3 text-left font-normal text-tinta-suave">
                                    (-) Reserva legal societaria ({{ number_format($estados['tasa_reserva_legal'] ?? 7.0, 2) }}% Art. 123 C. Com.)
                                </th>
                                <td class="px-5 py-3 text-right">{{ $egreso($res['reserva_legal'] ?? 0) }}</td>
                            </tr>
                            <tr class="font-semibold text-azul">
                                <th scope="row" colspan="2" class="px-5 py-3 text-left">Utilidad antes de ISR (renta imponible)</th>
                                <td class="px-5 py-3 text-right {{ $tono($res['utilidad_antes_isr'] ?? $res['utilidad_antes_impuestos']) }}">{{ $dinero($res['utilidad_antes_isr'] ?? $res['utilidad_antes_impuestos']) }}</td>
                            </tr>
                            <tr>
                                <th scope="row" colspan="2" class="px-5 py-3 text-left font-normal text-tinta-suave">
                                    (-) Impuesto sobre la renta ({{ number_format($estados['tasa_isr'], 2) }}% Art. 41 LISR)
                                </th>
                                <td class="px-5 py-3 text-right">{{ $egreso($res['impuesto_renta']) }}</td>
                            </tr>
                        </tbody>
                        <tfoot class="border-t border-linea bg-azul-100/50">
                            <tr class="font-semibold text-azul">
                                <th scope="row" colspan="2" class="px-5 py-3.5 text-left">
                                    {{ $res['resultado_periodo'] >= 0 ? 'Utilidad neta del período' : 'Pérdida neta del período' }}
                                </th>
                                <td class="px-5 py-3.5 text-right {{ $tono($res['resultado_periodo']) }}">{{ $dinero($res['resultado_periodo']) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </article>

            {{-- ESTADO DE CAMBIOS EN EL PATRIMONIO --}}
            <article data-ef-panel="patrimonio" aria-labelledby="titulo-patrimonio"
                     class="overflow-hidden rounded-marca border border-linea bg-blanco">
                <header class="border-b border-linea px-5 py-4">
                    <h2 id="titulo-patrimonio" class="text-lg font-semibold text-azul">Estado de cambios en el patrimonio</h2>
                    <p class="mt-1 text-[15px] text-tinta-suave tabular-nums">Del {{ $inicio }} al {{ $corte }} (USD)</p>
                </header>

                @php
                    $resAnteriores = (float) ($pat['resultados_anteriores'] ?? 0);
                    $reservaPat = (float) ($pat['reserva_legal'] ?? 0);
                    $aperturaTotal = $pat['capital_inicial'] + $resAnteriores;
                    $cierreCapital = $pat['capital_inicial'] + $pat['aportes_adicionales'] + $reservaPat;
                    $cierreResultados = $resAnteriores + $pat['resultado_periodo'];
                @endphp

                <div class="overflow-x-auto">
                    <table class="w-full min-w-[40rem] border-collapse text-left text-[15px] tabular-nums">
                        <caption class="sr-only">Cambios en el patrimonio del {{ $inicio }} al {{ $corte }}</caption>
                        <thead class="border-b border-linea text-sm text-tinta-suave">
                            <tr>
                                <th scope="col" class="px-5 py-3 font-medium">Concepto</th>
                                <th scope="col" class="px-5 py-3 text-right font-medium">Capital y reservas</th>
                                <th scope="col" class="px-5 py-3 text-right font-medium">Resultados</th>
                                <th scope="col" class="px-5 py-3 text-right font-medium">Total patrimonio</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-linea">
                            <tr>
                                <th scope="row" class="px-5 py-3 text-left font-medium">Saldo al inicio del período</th>
                                <td class="px-5 py-3 text-right">{{ $dinero($pat['capital_inicial']) }}</td>
                                <td class="px-5 py-3 text-right {{ $tono($resAnteriores) }}">{{ $dinero($resAnteriores) }}</td>
                                <td class="px-5 py-3 text-right font-semibold text-azul">{{ $dinero($aperturaTotal) }}</td>
                            </tr>
                            <tr>
                                <th scope="row" class="px-5 py-3 text-left font-normal">Aportes y movimientos directos de capital</th>
                                <td class="px-5 py-3 text-right">{{ $dinero($pat['aportes_adicionales']) }}</td>
                                <td class="px-5 py-3 text-right">$0.00</td>
                                <td class="px-5 py-3 text-right">{{ $dinero($pat['aportes_adicionales']) }}</td>
                            </tr>
                            @if ($reservaPat > 0)
                                <tr>
                                    <th scope="row" class="px-5 py-3 text-left font-normal">Reserva legal del período (7.00% Art. 123 C. Com.)</th>
                                    <td class="px-5 py-3 text-right">{{ $dinero($reservaPat) }}</td>
                                    <td class="px-5 py-3 text-right">$0.00</td>
                                    <td class="px-5 py-3 text-right">{{ $dinero($reservaPat) }}</td>
                                </tr>
                            @endif
                            <tr>
                                <th scope="row" class="px-5 py-3 text-left font-normal">Resultado integral del período</th>
                                <td class="px-5 py-3 text-right">$0.00</td>
                                <td class="px-5 py-3 text-right {{ $tono($pat['resultado_periodo']) }}">{{ $dinero($pat['resultado_periodo']) }}</td>
                                <td class="px-5 py-3 text-right {{ $tono($pat['resultado_periodo']) }}">{{ $dinero($pat['resultado_periodo']) }}</td>
                            </tr>
                        </tbody>
                        <tfoot class="border-t border-linea bg-azul-100/50">
                            <tr class="font-semibold text-azul">
                                <th scope="row" class="px-5 py-3.5 text-left">Saldo final del patrimonio neto</th>
                                <td class="px-5 py-3.5 text-right">{{ $dinero($cierreCapital) }}</td>
                                <td class="px-5 py-3.5 text-right {{ $tono($cierreResultados) }}">{{ $dinero($cierreResultados) }}</td>
                                <td class="px-5 py-3.5 text-right">{{ $dinero($pat['patrimonio_final']) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </article>

            {{-- ESTADO DE SITUACIÓN FINANCIERA --}}
            <article data-ef-panel="balance" aria-labelledby="titulo-balance"
                     class="overflow-hidden rounded-marca border border-linea bg-blanco">
                <header class="flex flex-wrap items-start justify-between gap-x-6 gap-y-3 border-b border-linea px-5 py-4">
                    <div class="min-w-0">
                        <h2 id="titulo-balance" class="text-lg font-semibold text-azul">Estado de situación financiera</h2>
                        <p class="mt-1 text-[15px] text-tinta-suave tabular-nums">Saldos acumulados al {{ $corte }} (USD)</p>
                    </div>

                    @if ($bal['cuadra'])
                        <span class="inline-flex items-center gap-1.5 rounded-full  px-3 py-1 text-sm font-medium text-exito">
                            Activo = pasivo + patrimonio
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 rounded-full  px-3 py-1 text-sm font-medium text-peligro">
                            <x-icono nombre="alerta" class="size-4" />
                            Diferencia de {{ $dinero(abs($bal['total_activo'] - $bal['total_pasivo_patrimonio'])) }}
                        </span>
                    @endif
                </header>

                <div class="grid lg:grid-cols-2 lg:divide-x lg:divide-linea">
                    {{-- Activos --}}
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[26rem] border-collapse text-left text-[15px] tabular-nums">
                            <caption class="border-b border-linea px-5 py-3 text-left text-sm font-medium text-tinta-suave">Activos</caption>
                            <tbody class="divide-y divide-linea">
                                <tr class="bg-neutro/60">
                                    <th scope="colgroup" colspan="3" class="px-5 py-2.5 text-sm font-semibold text-azul">Activo corriente</th>
                                </tr>
                                @foreach ($bal['activos_corrientes'] as $cuenta)
                                    <tr>
                                        <td class="w-24 px-5 py-3 whitespace-nowrap text-tinta-suave">{{ $cuenta['codigo'] }}</td>
                                        <td class="px-5 py-3">{{ $cuenta['cuenta'] }}</td>
                                        <td class="px-5 py-3 text-right">{{ $dinero($cuenta['monto_balance']) }}</td>
                                    </tr>
                                @endforeach
                                <tr class="font-semibold text-azul">
                                    <th scope="row" colspan="2" class="px-5 py-3 text-left">Total activo corriente</th>
                                    <td class="px-5 py-3 text-right">{{ $dinero($bal['total_activo_corriente']) }}</td>
                                </tr>

                                <tr class="bg-neutro/60">
                                    <th scope="colgroup" colspan="3" class="px-5 py-2.5 text-sm font-semibold text-azul">Activo no corriente</th>
                                </tr>
                                @foreach ($bal['activos_no_corrientes'] as $cuenta)
                                    <tr>
                                        <td class="px-5 py-3 whitespace-nowrap text-tinta-suave">{{ $cuenta['codigo'] }}</td>
                                        <td class="px-5 py-3">{{ $cuenta['cuenta'] }}</td>
                                        <td class="px-5 py-3 text-right">
                                            {{ $cuenta['monto_balance'] < 0 ? $egreso($cuenta['monto_balance']) : $dinero($cuenta['monto_balance']) }}
                                        </td>
                                    </tr>
                                @endforeach
                                <tr class="font-semibold text-azul">
                                    <th scope="row" colspan="2" class="px-5 py-3 text-left">Total activo no corriente</th>
                                    <td class="px-5 py-3 text-right">{{ $dinero($bal['total_activo_no_corriente']) }}</td>
                                </tr>
                            </tbody>
                            <tfoot class="border-t border-linea bg-azul-100/50">
                                <tr class="font-semibold text-azul">
                                    <th scope="row" colspan="2" class="px-5 py-3.5 text-left">Total activos</th>
                                    <td class="px-5 py-3.5 text-right">{{ $dinero($bal['total_activo']) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    {{-- Pasivos y patrimonio --}}
                    <div class="overflow-x-auto border-t border-linea lg:border-t-0">
                        <table class="w-full min-w-[26rem] border-collapse text-left text-[15px] tabular-nums">
                            <caption class="border-b border-linea px-5 py-3 text-left text-sm font-medium text-tinta-suave">Pasivos y patrimonio</caption>
                            <tbody class="divide-y divide-linea">
                                <tr class="bg-neutro/60">
                                    <th scope="colgroup" colspan="3" class="px-5 py-2.5 text-sm font-semibold text-azul">Pasivo corriente</th>
                                </tr>
                                @foreach ($bal['pasivos_corrientes'] as $cuenta)
                                    <tr>
                                        <td class="w-24 px-5 py-3 whitespace-nowrap text-tinta-suave">{{ $cuenta['codigo'] }}</td>
                                        <td class="px-5 py-3">{{ $cuenta['cuenta'] }}</td>
                                        <td class="px-5 py-3 text-right">{{ $dinero($cuenta['monto_balance']) }}</td>
                                    </tr>
                                @endforeach
                                <tr class="font-semibold text-azul">
                                    <th scope="row" colspan="2" class="px-5 py-3 text-left">Total pasivo corriente</th>
                                    <td class="px-5 py-3 text-right">{{ $dinero($bal['total_pasivo_corriente']) }}</td>
                                </tr>

                                @if ($bal['pasivos_no_corrientes']->isNotEmpty())
                                    <tr class="bg-neutro/60">
                                        <th scope="colgroup" colspan="3" class="px-5 py-2.5 text-sm font-semibold text-azul">Pasivo no corriente</th>
                                    </tr>
                                    @foreach ($bal['pasivos_no_corrientes'] as $cuenta)
                                        <tr>
                                            <td class="px-5 py-3 whitespace-nowrap text-tinta-suave">{{ $cuenta['codigo'] }}</td>
                                            <td class="px-5 py-3">{{ $cuenta['cuenta'] }}</td>
                                            <td class="px-5 py-3 text-right">{{ $dinero($cuenta['monto_balance']) }}</td>
                                        </tr>
                                    @endforeach
                                @endif

                                <tr class="font-semibold text-azul">
                                    <th scope="row" colspan="2" class="px-5 py-3 text-left">Total pasivos</th>
                                    <td class="px-5 py-3 text-right">{{ $dinero($bal['total_pasivo']) }}</td>
                                </tr>

                                <tr class="bg-neutro/60">
                                    <th scope="colgroup" colspan="3" class="px-5 py-2.5 text-sm font-semibold text-azul">Patrimonio neto</th>
                                </tr>
                                @foreach ($pat['cuentas'] as $cuenta)
                                    <tr>
                                        <td class="px-5 py-3 whitespace-nowrap text-tinta-suave">{{ $cuenta['codigo'] }}</td>
                                        <td class="px-5 py-3">{{ $cuenta['cuenta'] }}</td>
                                        <td class="px-5 py-3 text-right">{{ $dinero($cuenta['saldo_final']) }}</td>
                                    </tr>
                                @endforeach
                                @if (abs($bal['reserva_legal'] ?? 0) >= 0.01)
                                    <tr>
                                        <td class="px-5 py-3 text-tinta-suave">3102</td>
                                        <td class="px-5 py-3">Reserva legal (7%)</td>
                                        <td class="px-5 py-3 text-right">{{ $dinero($bal['reserva_legal']) }}</td>
                                    </tr>
                                @endif
                                @if (abs($bal['resultados_anteriores'] ?? 0) >= 0.01)
                                    <tr>
                                        <td class="px-5 py-3 text-tinta-suave">3200</td>
                                        <td class="px-5 py-3">Resultados acumulados anteriores</td>
                                        <td class="px-5 py-3 text-right {{ $tono($bal['resultados_anteriores']) }}">{{ $dinero($bal['resultados_anteriores']) }}</td>
                                    </tr>
                                @endif
                                <tr>
                                    <td class="px-5 py-3 text-tinta-suave">3103</td>
                                    <td class="px-5 py-3">Utilidad del presente ejercicio</td>
                                    <td class="px-5 py-3 text-right {{ $tono($pat['resultado_periodo']) }}">{{ $dinero($pat['resultado_periodo']) }}</td>
                                </tr>
                                <tr class="font-semibold text-azul">
                                    <th scope="row" colspan="2" class="px-5 py-3 text-left">Total patrimonio neto</th>
                                    <td class="px-5 py-3 text-right">{{ $dinero($bal['patrimonio_final']) }}</td>
                                </tr>
                            </tbody>
                            <tfoot class="border-t border-linea bg-azul-100/50">
                                <tr class="font-semibold text-azul">
                                    <th scope="row" colspan="2" class="px-5 py-3.5 text-left">Total pasivo y patrimonio</th>
                                    <td class="px-5 py-3.5 text-right">{{ $dinero($bal['total_pasivo_patrimonio']) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </article>

            {{-- ESTADO DE FLUJOS DE EFECTIVO --}}
            <article data-ef-panel="flujos" aria-labelledby="titulo-flujos"
                     class="overflow-hidden rounded-marca border border-linea bg-blanco">
                <header class="border-b border-linea px-5 py-4">
                    <h2 id="titulo-flujos" class="text-lg font-semibold text-azul">Estado de flujos de efectivo</h2>
                    <p class="mt-1 text-[15px] text-tinta-suave tabular-nums">
                        Del {{ $inicio }} al {{ $corte }} (caja y bancos, USD)
                    </p>
                </header>

                <div class="grid lg:grid-cols-2 lg:divide-x lg:divide-linea">
                    {{-- Método directo --}}
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[26rem] border-collapse text-left text-[15px] tabular-nums">
                            <caption class="border-b border-linea px-5 py-3 text-left text-sm font-medium text-tinta-suave">Método directo</caption>
                            <tbody class="divide-y divide-linea">
                                <tr class="bg-neutro/60">
                                    <th scope="colgroup" colspan="2" class="px-5 py-2.5 text-sm font-semibold text-azul">Actividades de operación</th>
                                </tr>
                                <tr>
                                    <td class="px-5 py-3">Cobros recibidos de clientes</td>
                                    <td class="px-5 py-3 text-right">{{ $dinero($flu['cobros_clientes']) }}</td>
                                </tr>
                                <tr>
                                    <td class="px-5 py-3">Pagos de gastos operativos y proveedores</td>
                                    <td class="px-5 py-3 text-right">{{ $egreso($flu['pagos_operativos']) }}</td>
                                </tr>
                                <tr class="font-semibold text-azul">
                                    <th scope="row" class="px-5 py-3 text-left">Flujo neto de operación</th>
                                    <td class="px-5 py-3 text-right {{ $tono($flu['flujo_operacion']) }}">{{ $dinero($flu['flujo_operacion']) }}</td>
                                </tr>
                                <tr>
                                    <td class="px-5 py-3">Flujo neto de actividades de inversión</td>
                                    <td class="px-5 py-3 text-right {{ $tono($flu['flujo_inversion']) }}">{{ $dinero($flu['flujo_inversion']) }}</td>
                                </tr>
                                <tr>
                                    <td class="px-5 py-3">Flujo neto de actividades de financiamiento</td>
                                    <td class="px-5 py-3 text-right {{ $tono($flu['flujo_financiamiento']) }}">{{ $dinero($flu['flujo_financiamiento']) }}</td>
                                </tr>
                                <tr class="font-semibold text-azul">
                                    <th scope="row" class="px-5 py-3 text-left">Aumento (disminución) neto de efectivo</th>
                                    <td class="px-5 py-3 text-right {{ $tono($flu['variacion_neta']) }}">{{ $dinero($flu['variacion_neta']) }}</td>
                                </tr>
                                <tr>
                                    <td class="px-5 py-3">(+) Efectivo al inicio del período</td>
                                    <td class="px-5 py-3 text-right">{{ $dinero($flu['efectivo_inicial']) }}</td>
                                </tr>
                            </tbody>
                            <tfoot class="border-t border-linea bg-azul-100/50">
                                <tr class="font-semibold text-azul">
                                    <th scope="row" class="px-5 py-3.5 text-left">Efectivo al final del período</th>
                                    <td class="px-5 py-3.5 text-right">{{ $dinero($flu['efectivo_final']) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    {{-- Conciliación por método indirecto --}}
                    <div class="overflow-x-auto border-t border-linea lg:border-t-0">
                        <table class="w-full min-w-[26rem] border-collapse text-left text-[15px] tabular-nums">
                            <caption class="border-b border-linea px-5 py-3 text-left text-sm font-medium text-tinta-suave">Conciliación (método indirecto)</caption>
                            <tbody class="divide-y divide-linea">
                                <tr>
                                    <td class="px-5 py-3">Resultado neto del período</td>
                                    <td class="px-5 py-3 text-right {{ $tono($flu['indirecto']['resultado_periodo']) }}">{{ $dinero($flu['indirecto']['resultado_periodo']) }}</td>
                                </tr>
                                <tr>
                                    <td class="px-5 py-3">(+) Depreciación del período, sin salida de efectivo</td>
                                    <td class="px-5 py-3 text-right">{{ $dinero($flu['indirecto']['depreciacion']) }}</td>
                                </tr>
                                <tr>
                                    <td class="px-5 py-3">Disminución (aumento) en inventarios (1103)</td>
                                    <td class="px-5 py-3 text-right {{ $tono($flu['indirecto']['variacion_inventario']) }}">{{ $dinero($flu['indirecto']['variacion_inventario']) }}</td>
                                </tr>
                                <tr>
                                    <td class="px-5 py-3">Disminución (aumento) en otros activos corrientes (IVA, anticipos, clientes)</td>
                                    <td class="px-5 py-3 text-right {{ $tono($flu['indirecto']['variacion_otros_activos']) }}">{{ $dinero($flu['indirecto']['variacion_otros_activos']) }}</td>
                                </tr>
                                <tr>
                                    <td class="px-5 py-3">Aumento (disminución) en pasivos operativos corrientes</td>
                                    <td class="px-5 py-3 text-right {{ $tono($flu['indirecto']['variacion_pasivo_corriente']) }}">{{ $dinero($flu['indirecto']['variacion_pasivo_corriente']) }}</td>
                                </tr>
                            </tbody>
                            <tfoot class="border-t border-linea bg-azul-100/50">
                                <tr class="font-semibold text-azul">
                                    <th scope="row" class="px-5 py-3.5 text-left">Flujo neto de operación conciliado</th>
                                    <td class="px-5 py-3.5 text-right {{ $tono($flu['flujo_operacion']) }}">{{ $dinero($flu['flujo_operacion']) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </article>
        </div>
    </div>

    <script src="{{ asset('js/admin/estados-financieros.js') }}" defer></script>
@endsection
