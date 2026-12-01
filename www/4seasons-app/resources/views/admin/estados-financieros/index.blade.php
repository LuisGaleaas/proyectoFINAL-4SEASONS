@extends('layouts.app')

@section('title', '4Seasons | Estados Financieros')

@section('content')
    @php
        $res = $estados['resultados'];
        $pat = $estados['patrimonio'];
        $bal = $estados['balance'];
        $flu = $estados['flujos'];
    @endphp

    <style>
        @media print {
            @page {
                size: letter portrait;
                margin: 1.2cm;
            }

            body {
                background: #ffffff !important;
                color: #1F2856 !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            header.bg-azul {
                background-color: #1F2856 !important;
                color: #ffffff !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            header.bg-azul h2,
            header.bg-azul p,
            header.bg-azul span {
                color: #ffffff !important;
            }

            [data-ef-panel] {
                break-inside: avoid;
                page-break-inside: avoid;
                margin-bottom: 1.25rem !important;
                box-shadow: none !important;
                border: 1px solid #cbd5e1 !important;
            }

            .logo-print {
                width: 150px !important;
                height: auto !important;
                image-rendering: crisp-edges;
            }
        }
    </style>

    <div class="mx-auto max-w-6xl px-4 pt-6 pb-20 sm:px-6 lg:px-8">
        {{-- Encabezado institucional exclusivo para impresión / PDF --}}
        <div class="mb-6 hidden items-center justify-between border-b-2 border-azul pb-4 print:flex">
            <div class="flex items-center gap-4">
                <img src="{{ asset('images/marca/4seasons-logo.svg') }}"
                     alt="4Seasons"
                     class="logo-print h-12 w-auto" />
                <div>
                    <p class="text-xs font-semibold tracking-wider text-aqua-600 uppercase">
                        Reporte Contable Oficial · NIIF para PYMES
                    </p>
                    <h2 class="text-xl font-bold text-azul">
                        {{ $empresa->nombre ?? '4Seasons' }}
                    </h2>
                    <p class="text-xs text-tinta-suave">
                        {{ $empresa->giro ?? 'Comercialización de prendas de vestir y accesorios' }}
                    </p>
                </div>
            </div>
            <div class="text-right text-xs text-azul">
                <p class="font-semibold">Estados Financieros Básicos</p>
                <p>
                    Período: <strong>{{ \Illuminate\Support\Carbon::parse($estados['fecha_inicio'])->format('d/m/Y') }}</strong>
                    al <strong>{{ \Illuminate\Support\Carbon::parse($estados['fecha_corte'])->format('d/m/Y') }}</strong>
                </p>
                <p>Moneda: Dólares (USD)</p>
            </div>
        </div>

        {{-- Encabezado en pantalla --}}
        <div class="mb-8 flex flex-wrap items-end justify-between gap-4 border-b border-linea pb-6 print:hidden">
            <div>
                <p class="text-sm font-medium text-aqua-600">
                    Contabilidad General · NIIF para las PYMES
                </p>
                <h1 class="mt-1 text-3xl font-semibold tracking-[-0.02em] text-azul">
                    {{ $empresa->nombre ?? '4Seasons' }} — Estados Financieros
                </h1>
                <p class="mt-1 text-sm text-tinta-suave">
                    Cifras expresadas en Dólares de los Estados Unidos de América (USD) · Período del
                    <strong class="text-azul">{{ \Illuminate\Support\Carbon::parse($estados['fecha_inicio'])->format('d/m/Y') }}</strong>
                    al
                    <strong class="text-azul">{{ \Illuminate\Support\Carbon::parse($estados['fecha_corte'])->format('d/m/Y') }}</strong>
                    ({{ $estados['total_partidas'] }} partidas en el rango)
                </p>
            </div>

            {{-- Filtro por rango de fechas y botones de exportación --}}
            <div class="flex flex-wrap items-end gap-2.5">
                <form method="GET" action="{{ route('admin.estados-financieros.index') }}" class="flex flex-wrap items-end gap-2">
                    <div>
                        <label for="fecha_inicio" class="mb-1 block text-xs font-medium text-tinta-suave">
                            Fecha de inicio
                        </label>
                        <input type="date"
                               id="fecha_inicio"
                               name="fecha_inicio"
                               value="{{ $estados['fecha_inicio'] }}"
                               class="h-10 rounded-marca-sm border border-linea bg-blanco px-3 text-sm text-azul focus:border-aqua focus:outline-none" />
                    </div>
                    <div>
                        <label for="fecha_corte" class="mb-1 block text-xs font-medium text-tinta-suave">
                            Fecha de fin (corte)
                        </label>
                        <input type="date"
                               id="fecha_corte"
                               name="fecha_corte"
                               value="{{ $estados['fecha_corte'] }}"
                               class="h-10 rounded-marca-sm border border-linea bg-blanco px-3 text-sm text-azul focus:border-aqua focus:outline-none" />
                    </div>
                    <button type="submit"
                            class="h-10 cursor-pointer rounded-marca-sm bg-azul px-4 text-sm font-medium text-blanco hover:bg-azul-700">
                        Filtrar
                    </button>
                </form>

                <a id="btn-export-excel"
                   href="{{ route('admin.estados-financieros.excel', ['fecha_inicio' => $estados['fecha_inicio'], 'fecha_corte' => $estados['fecha_corte'], 'estado' => 'todos']) }}"
                   class="inline-flex h-10 items-center gap-1.5 rounded-marca-sm border border-emerald-700/40 bg-emerald-50 px-3.5 text-sm font-medium text-emerald-800 transition hover:bg-emerald-100">
                    Excel (.xlsx)
                </a>

                <a id="btn-export-csv"
                   href="{{ route('admin.estados-financieros.csv', ['fecha_inicio' => $estados['fecha_inicio'], 'fecha_corte' => $estados['fecha_corte'], 'estado' => 'todos']) }}"
                   class="inline-flex h-10 items-center gap-1.5 rounded-marca-sm border border-emerald-700/40 bg-emerald-50 px-3.5 text-sm font-medium text-emerald-800 transition hover:bg-emerald-100">
                    CSV
                </a>

                <button type="button"
                        onclick="window.print()"
                        class="inline-flex h-10 cursor-pointer items-center gap-1.5 rounded-marca-sm border border-azul/30 bg-blanco px-3.5 text-sm font-medium text-azul transition hover:border-azul">
                    Imprimir / PDF
                </button>
            </div>
        </div>

        {{-- Resumen ejecutivo de cuadre contable --}}
        <div class="mb-8 grid grid-cols-2 gap-4 sm:grid-cols-4">
            <div class="rounded-marca border border-linea bg-blanco p-4">
                <span class="text-xs font-medium text-tinta-suave">Resultado del Período</span>
                <p class="mt-1 text-xl font-semibold tabular-nums {{ $res['resultado_periodo'] >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                    {{ $res['resultado_periodo'] < 0 ? '-$' . number_format(abs($res['resultado_periodo']), 2) : '$' . number_format($res['resultado_periodo'], 2) }}
                </p>
            </div>

            <div class="rounded-marca border border-linea bg-blanco p-4">
                <span class="text-xs font-medium text-tinta-suave">Total Activos al Cierre</span>
                <p class="mt-1 text-xl font-semibold text-azul tabular-nums">
                    ${{ number_format($bal['total_activo'], 2) }}
                </p>
            </div>

            <div class="rounded-marca border border-linea bg-blanco p-4">
                <span class="text-xs font-medium text-tinta-suave">Patrimonio Neto Final</span>
                <p class="mt-1 text-xl font-semibold text-azul tabular-nums">
                    ${{ number_format($pat['patrimonio_final'], 2) }}
                </p>
            </div>

            <div class="rounded-marca border border-linea bg-blanco p-4">
                <span class="text-xs font-medium text-tinta-suave">Efectivo al Cierre (1101)</span>
                <p class="mt-1 text-xl font-semibold text-aqua-600 tabular-nums">
                    ${{ number_format($flu['efectivo_final'], 2) }}
                </p>
            </div>
        </div>

        {{-- Navegación por pestañas --}}
        <div class="mb-6 flex flex-wrap gap-2 border-b border-linea pb-3 print:hidden" role="tablist">
            <button type="button" data-ef-tab="todos"
                    class="ef-tab-btn cursor-pointer rounded-marca-sm bg-azul px-4 py-2 text-xs font-semibold text-blanco">
                Ver los 4 Estados
            </button>
            <button type="button" data-ef-tab="resultados"
                    class="ef-tab-btn cursor-pointer rounded-marca-sm border border-linea bg-blanco px-4 py-2 text-xs font-medium text-azul hover:border-azul">
                1. Estado de Resultados
            </button>
            <button type="button" data-ef-tab="patrimonio"
                    class="ef-tab-btn cursor-pointer rounded-marca-sm border border-linea bg-blanco px-4 py-2 text-xs font-medium text-azul hover:border-azul">
                2. Cambios en el Patrimonio
            </button>
            <button type="button" data-ef-tab="balance"
                    class="ef-tab-btn cursor-pointer rounded-marca-sm border border-linea bg-blanco px-4 py-2 text-xs font-medium text-azul hover:border-azul">
                3. Situación Financiera
            </button>
            <button type="button" data-ef-tab="flujos"
                    class="ef-tab-btn cursor-pointer rounded-marca-sm border border-linea bg-blanco px-4 py-2 text-xs font-medium text-azul hover:border-azul">
                4. Flujos de Efectivo
            </button>
        </div>

        <div class="space-y-10">
            {{-- ===================================================================== --}}
            {{-- 1. ESTADO DE RESULTADOS INTEGRAL                                      --}}
            {{-- ===================================================================== --}}
            <section data-ef-panel="resultados" class="overflow-hidden rounded-marca border border-linea bg-blanco shadow-xs">
                <header class="bg-azul px-6 py-4 text-blanco">
                    <h2 class="text-lg font-semibold">1. Estado de Resultados Integral</h2>
                    <p class="text-xs text-azul-100">
                        Del {{ \Illuminate\Support\Carbon::parse($estados['fecha_inicio'])->format('d/m/Y') }}
                        al {{ \Illuminate\Support\Carbon::parse($estados['fecha_corte'])->format('d/m/Y') }} (USD)
                    </p>
                </header>

                <div class="p-6">
                    <table class="w-full border-collapse text-sm tabular-nums">
                        <tbody class="divide-y divide-linea">
                            <tr class="bg-neutro/60 font-semibold text-azul">
                                <td colspan="3" class="px-3 py-2">INGRESOS DE ACTIVIDADES ORDINARIAS</td>
                            </tr>
                            @foreach ($res['ingresos'] as $cuenta)
                                <tr>
                                    <td class="w-24 px-3 py-2 text-xs text-tinta-suave">{{ $cuenta['codigo'] }}</td>
                                    <td class="px-3 py-2">{{ $cuenta['cuenta'] }}</td>
                                    <td class="px-3 py-2 text-right">${{ number_format($cuenta['movimiento_periodo'], 2) }}</td>
                                </tr>
                            @endforeach
                            <tr class="font-semibold text-azul">
                                <td colspan="2" class="px-3 py-2">Total Ingresos Ordinarios</td>
                                <td class="px-3 py-2 text-right">${{ number_format($res['total_ingresos'], 2) }}</td>
                            </tr>

                            <tr class="bg-neutro/60 font-semibold text-azul">
                                <td colspan="3" class="px-3 py-2">(-) COSTO DE VENTAS</td>
                            </tr>
                            @foreach ($res['costos'] as $cuenta)
                                <tr>
                                    <td class="px-3 py-2 text-xs text-tinta-suave">{{ $cuenta['codigo'] }}</td>
                                    <td class="px-3 py-2">{{ $cuenta['cuenta'] }}</td>
                                    <td class="px-3 py-2 text-right text-rose-700">(${{ number_format($cuenta['movimiento_periodo'], 2) }})</td>
                                </tr>
                            @endforeach

                            <tr class="bg-azul-100/40 font-semibold text-azul">
                                <td colspan="2" class="px-3 py-2.5">UTILIDAD BRUTA EN VENTAS</td>
                                <td class="px-3 py-2.5 text-right">${{ number_format($res['utilidad_bruta'], 2) }}</td>
                            </tr>

                            <tr class="bg-neutro/60 font-semibold text-azul">
                                <td colspan="3" class="px-3 py-2">(-) GASTOS DE OPERACIÓN</td>
                            </tr>
                            @foreach ($res['gastos'] as $cuenta)
                                <tr>
                                    <td class="px-3 py-2 text-xs text-tinta-suave">{{ $cuenta['codigo'] }}</td>
                                    <td class="px-3 py-2">{{ $cuenta['cuenta'] }}</td>
                                    <td class="px-3 py-2 text-right text-rose-700">(${{ number_format($cuenta['movimiento_periodo'], 2) }})</td>
                                </tr>
                            @endforeach
                            <tr class="font-semibold text-azul">
                                <td colspan="2" class="px-3 py-2">Total Gastos de Operación</td>
                                <td class="px-3 py-2 text-right text-rose-700">(${{ number_format($res['total_gastos'], 2) }})</td>
                            </tr>

                            <tr class="font-semibold text-azul">
                                <td colspan="2" class="px-3 py-2.5">Utilidad (Pérdida) Antes de Impuestos</td>
                                <td class="px-3 py-2.5 text-right">
                                    {{ $res['utilidad_antes_impuestos'] < 0 ? '-$' . number_format(abs($res['utilidad_antes_impuestos']), 2) : '$' . number_format($res['utilidad_antes_impuestos'], 2) }}
                                </td>
                            </tr>

                            <tr>
                                <td colspan="2" class="px-3 py-2 text-tinta-suave">
                                    (-) Impuesto Sobre la Renta ({{ number_format($estados['tasa_isr'], 2) }}% — aplica solo sobre utilidad positiva)
                                </td>
                                <td class="px-3 py-2 text-right">${{ number_format($res['impuesto_renta'], 2) }}</td>
                            </tr>

                            <tr class="bg-aqua-100/70 text-base font-semibold text-azul-900">
                                <td colspan="2" class="px-3 py-3">
                                    {{ $res['resultado_periodo'] >= 0 ? 'UTILIDAD NETA DEL PERÍODO' : 'PÉRDIDA NETA DEL PERÍODO' }}
                                </td>
                                <td class="px-3 py-3 text-right {{ $res['resultado_periodo'] >= 0 ? 'text-emerald-800' : 'text-rose-700' }}">
                                    {{ $res['resultado_periodo'] < 0 ? '-$' . number_format(abs($res['resultado_periodo']), 2) : '$' . number_format($res['resultado_periodo'], 2) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- ===================================================================== --}}
            {{-- 2. ESTADO DE CAMBIOS EN EL PATRIMONIO                                 --}}
            {{-- ===================================================================== --}}
            <section data-ef-panel="patrimonio" class="overflow-hidden rounded-marca border border-linea bg-blanco shadow-xs">
                <header class="bg-azul px-6 py-4 text-blanco">
                    <h2 class="text-lg font-semibold">2. Estado de Cambios en el Patrimonio</h2>
                    <p class="text-xs text-azul-100">
                        Del {{ \Illuminate\Support\Carbon::parse($estados['fecha_inicio'])->format('d/m/Y') }}
                        al {{ \Illuminate\Support\Carbon::parse($estados['fecha_corte'])->format('d/m/Y') }} (USD)
                    </p>
                </header>

                <div class="overflow-x-auto p-6">
                    @php
                        $resAnteriores = (float) ($pat['resultados_anteriores'] ?? 0);
                        $aperturaTotal = $pat['capital_inicial'] + $resAnteriores;
                        $cierreCapital = $pat['capital_inicial'] + $pat['aportes_adicionales'];
                        $cierreResultados = $resAnteriores + $pat['resultado_periodo'];
                    @endphp
                    <table class="w-full border-collapse text-sm tabular-nums">
                        <thead class="bg-neutro text-left text-xs font-semibold text-azul">
                            <tr>
                                <th class="px-3 py-2.5">Concepto</th>
                                <th class="px-3 py-2.5 text-right">Capital Social (3101)</th>
                                <th class="px-3 py-2.5 text-right">Resultados Acum. y Período</th>
                                <th class="px-3 py-2.5 text-right">Total Patrimonio</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-linea">
                            <tr>
                                <td class="px-3 py-2.5 font-medium">Saldo de apertura del período</td>
                                <td class="px-3 py-2.5 text-right">${{ number_format($pat['capital_inicial'], 2) }}</td>
                                <td class="px-3 py-2.5 text-right">
                                    {{ $resAnteriores < 0 ? '-$' . number_format(abs($resAnteriores), 2) : '$' . number_format($resAnteriores, 2) }}
                                </td>
                                <td class="px-3 py-2.5 text-right font-semibold">${{ number_format($aperturaTotal, 2) }}</td>
                            </tr>
                            <tr>
                                <td class="px-3 py-2.5">Aportes / movimientos directos de capital</td>
                                <td class="px-3 py-2.5 text-right">${{ number_format($pat['aportes_adicionales'], 2) }}</td>
                                <td class="px-3 py-2.5 text-right">$0.00</td>
                                <td class="px-3 py-2.5 text-right">${{ number_format($pat['aportes_adicionales'], 2) }}</td>
                            </tr>
                            <tr>
                                <td class="px-3 py-2.5">Resultado integral del período</td>
                                <td class="px-3 py-2.5 text-right">$0.00</td>
                                <td class="px-3 py-2.5 text-right {{ $pat['resultado_periodo'] >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                                    {{ $pat['resultado_periodo'] < 0 ? '-$' . number_format(abs($pat['resultado_periodo']), 2) : '$' . number_format($pat['resultado_periodo'], 2) }}
                                </td>
                                <td class="px-3 py-2.5 text-right {{ $pat['resultado_periodo'] >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                                    {{ $pat['resultado_periodo'] < 0 ? '-$' . number_format(abs($pat['resultado_periodo']), 2) : '$' . number_format($pat['resultado_periodo'], 2) }}
                                </td>
                            </tr>
                            <tr class="bg-aqua-100/70 text-base font-semibold text-azul-900">
                                <td class="px-3 py-3">SALDO FINAL DEL PATRIMONIO NETO</td>
                                <td class="px-3 py-3 text-right">${{ number_format($cierreCapital, 2) }}</td>
                                <td class="px-3 py-3 text-right">
                                    {{ $cierreResultados < 0 ? '-$' . number_format(abs($cierreResultados), 2) : '$' . number_format($cierreResultados, 2) }}
                                </td>
                                <td class="px-3 py-3 text-right">${{ number_format($pat['patrimonio_final'], 2) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- ===================================================================== --}}
            {{-- 3. ESTADO DE SITUACIÓN FINANCIERA (BALANCE GENERAL)                   --}}
            {{-- ===================================================================== --}}
            <section data-ef-panel="balance" class="overflow-hidden rounded-marca border border-linea bg-blanco shadow-xs">
                <header class="flex flex-wrap items-center justify-between gap-2 bg-azul px-6 py-4 text-blanco">
                    <div>
                        <h2 class="text-lg font-semibold">3. Estado de Situación Financiera (Balance General)</h2>
                        <p class="text-xs text-azul-100">
                            Saldos acumulados al {{ \Illuminate\Support\Carbon::parse($estados['fecha_corte'])->format('d/m/Y') }} (USD)
                        </p>
                    </div>
                    @if ($bal['cuadra'])
                        <span class="rounded-full bg-emerald-500/20 px-3 py-1 text-xs font-semibold text-emerald-200">
                            ✔ Ecuación Contable Cuadrada (A = P + C)
                        </span>
                    @else
                        <span class="rounded-full bg-rose-500/20 px-3 py-1 text-xs font-semibold text-rose-200">
                            ⚠ Diferencia detectada en balance
                        </span>
                    @endif
                </header>

                <div class="grid gap-8 p-6 lg:grid-cols-2">
                    {{-- Columna Izquierda: ACTIVOS --}}
                    <div>
                        <h3 class="border-b-2 border-azul pb-1.5 text-sm font-semibold text-azul uppercase">Activos</h3>
                        <table class="mt-2 w-full border-collapse text-sm tabular-nums">
                            <tbody class="divide-y divide-linea">
                                <tr class="bg-neutro/60 font-semibold text-azul">
                                    <td colspan="3" class="px-2.5 py-1.5 text-xs">ACTIVO CORRIENTE</td>
                                </tr>
                                @foreach ($bal['activos_corrientes'] as $cuenta)
                                    <tr>
                                        <td class="w-16 px-2.5 py-2 text-xs text-tinta-suave">{{ $cuenta['codigo'] }}</td>
                                        <td class="px-2.5 py-2">{{ $cuenta['cuenta'] }}</td>
                                        <td class="px-2.5 py-2 text-right">${{ number_format($cuenta['monto_balance'], 2) }}</td>
                                    </tr>
                                @endforeach
                                <tr class="font-semibold text-azul">
                                    <td colspan="2" class="px-2.5 py-2">Total Activo Corriente</td>
                                    <td class="px-2.5 py-2 text-right">${{ number_format($bal['total_activo_corriente'], 2) }}</td>
                                </tr>

                                <tr class="bg-neutro/60 font-semibold text-azul">
                                    <td colspan="3" class="px-2.5 py-1.5 text-xs">ACTIVO NO CORRIENTE</td>
                                </tr>
                                @foreach ($bal['activos_no_corrientes'] as $cuenta)
                                    <tr>
                                        <td class="px-2.5 py-2 text-xs text-tinta-suave">{{ $cuenta['codigo'] }}</td>
                                        <td class="px-2.5 py-2">{{ $cuenta['cuenta'] }}</td>
                                        <td class="px-2.5 py-2 text-right {{ $cuenta['monto_balance'] < 0 ? 'text-rose-700' : '' }}">
                                            {{ $cuenta['monto_balance'] < 0 ? '($' . number_format(abs($cuenta['monto_balance']), 2) . ')' : '$' . number_format($cuenta['monto_balance'], 2) }}
                                        </td>
                                    </tr>
                                @endforeach
                                <tr class="font-semibold text-azul">
                                    <td colspan="2" class="px-2.5 py-2">Total Activo No Corriente</td>
                                    <td class="px-2.5 py-2 text-right">${{ number_format($bal['total_activo_no_corriente'], 2) }}</td>
                                </tr>

                                <tr class="bg-aqua-100/70 text-base font-semibold text-azul-900">
                                    <td colspan="2" class="px-2.5 py-3">TOTAL ACTIVOS</td>
                                    <td class="px-2.5 py-3 text-right">${{ number_format($bal['total_activo'], 2) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    {{-- Columna Derecha: PASIVOS Y PATRIMONIO --}}
                    <div>
                        <h3 class="border-b-2 border-azul pb-1.5 text-sm font-semibold text-azul uppercase">Pasivos y Patrimonio</h3>
                        <table class="mt-2 w-full border-collapse text-sm tabular-nums">
                            <tbody class="divide-y divide-linea">
                                <tr class="bg-neutro/60 font-semibold text-azul">
                                    <td colspan="3" class="px-2.5 py-1.5 text-xs">PASIVO CORRIENTE</td>
                                </tr>
                                @foreach ($bal['pasivos_corrientes'] as $cuenta)
                                    <tr>
                                        <td class="w-16 px-2.5 py-2 text-xs text-tinta-suave">{{ $cuenta['codigo'] }}</td>
                                        <td class="px-2.5 py-2">{{ $cuenta['cuenta'] }}</td>
                                        <td class="px-2.5 py-2 text-right">${{ number_format($cuenta['monto_balance'], 2) }}</td>
                                    </tr>
                                @endforeach
                                <tr class="font-semibold text-azul">
                                    <td colspan="2" class="px-2.5 py-2">Total Pasivo Corriente</td>
                                    <td class="px-2.5 py-2 text-right">${{ number_format($bal['total_pasivo_corriente'], 2) }}</td>
                                </tr>

                                @if ($bal['pasivos_no_corrientes']->isNotEmpty())
                                    <tr class="bg-neutro/60 font-semibold text-azul">
                                        <td colspan="3" class="px-2.5 py-1.5 text-xs">PASIVO NO CORRIENTE</td>
                                    </tr>
                                    @foreach ($bal['pasivos_no_corrientes'] as $cuenta)
                                        <tr>
                                            <td class="px-2.5 py-2 text-xs text-tinta-suave">{{ $cuenta['codigo'] }}</td>
                                            <td class="px-2.5 py-2">{{ $cuenta['cuenta'] }}</td>
                                            <td class="px-2.5 py-2 text-right">${{ number_format($cuenta['monto_balance'], 2) }}</td>
                                        </tr>
                                    @endforeach
                                @endif

                                <tr class="font-semibold text-azul">
                                    <td colspan="2" class="px-2.5 py-2">Total Pasivos</td>
                                    <td class="px-2.5 py-2 text-right">${{ number_format($bal['total_pasivo'], 2) }}</td>
                                </tr>

                                <tr class="bg-neutro/60 font-semibold text-azul">
                                    <td colspan="3" class="px-2.5 py-1.5 text-xs">PATRIMONIO NETO</td>
                                </tr>
                                @foreach ($pat['cuentas'] as $cuenta)
                                    <tr>
                                        <td class="px-2.5 py-2 text-xs text-tinta-suave">{{ $cuenta['codigo'] }}</td>
                                        <td class="px-2.5 py-2">{{ $cuenta['cuenta'] }}</td>
                                        <td class="px-2.5 py-2 text-right">${{ number_format($cuenta['saldo_final'], 2) }}</td>
                                    </tr>
                                @endforeach
                                @if (abs($bal['resultados_anteriores'] ?? 0) >= 0.01)
                                    <tr>
                                        <td class="px-2.5 py-2 text-xs text-tinta-suave">3200</td>
                                        <td class="px-2.5 py-2">Resultados Acumulados Anteriores</td>
                                        <td class="px-2.5 py-2 text-right {{ $bal['resultados_anteriores'] < 0 ? 'text-rose-700' : 'text-emerald-700' }}">
                                            {{ $bal['resultados_anteriores'] < 0 ? '-$' . number_format(abs($bal['resultados_anteriores']), 2) : '$' . number_format($bal['resultados_anteriores'], 2) }}
                                        </td>
                                    </tr>
                                @endif
                                <tr>
                                    <td class="px-2.5 py-2 text-xs text-tinta-suave">3201</td>
                                    <td class="px-2.5 py-2">Resultado del Período</td>
                                    <td class="px-2.5 py-2 text-right {{ $pat['resultado_periodo'] < 0 ? 'text-rose-700' : 'text-emerald-700' }}">
                                        {{ $pat['resultado_periodo'] < 0 ? '-$' . number_format(abs($pat['resultado_periodo']), 2) : '$' . number_format($pat['resultado_periodo'], 2) }}
                                    </td>
                                </tr>
                                <tr class="font-semibold text-azul">
                                    <td colspan="2" class="px-2.5 py-2">Total Patrimonio Neto</td>
                                    <td class="px-2.5 py-2 text-right">${{ number_format($bal['patrimonio_final'], 2) }}</td>
                                </tr>

                                <tr class="bg-aqua-100/70 text-base font-semibold text-azul-900">
                                    <td colspan="2" class="px-2.5 py-3">TOTAL PASIVO Y PATRIMONIO</td>
                                    <td class="px-2.5 py-3 text-right">${{ number_format($bal['total_pasivo_patrimonio'], 2) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            {{-- ===================================================================== --}}
            {{-- 4. ESTADO DE FLUJOS DE EFECTIVO                                       --}}
            {{-- ===================================================================== --}}
            <section data-ef-panel="flujos" class="overflow-hidden rounded-marca border border-linea bg-blanco shadow-xs">
                <header class="bg-azul px-6 py-4 text-blanco">
                    <h2 class="text-lg font-semibold">4. Estado de Flujos de Efectivo</h2>
                    <p class="text-xs text-azul-100">
                        Del {{ \Illuminate\Support\Carbon::parse($estados['fecha_inicio'])->format('d/m/Y') }}
                        al {{ \Illuminate\Support\Carbon::parse($estados['fecha_corte'])->format('d/m/Y') }} (Cuenta 1101 · USD)
                    </p>
                </header>

                <div class="grid gap-8 p-6 lg:grid-cols-2">
                    {{-- Método Directo --}}
                    <div>
                        <h3 class="border-b border-linea pb-1.5 text-sm font-semibold text-azul">Método Directo</h3>
                        <table class="mt-2 w-full border-collapse text-sm tabular-nums">
                            <tbody class="divide-y divide-linea">
                                <tr class="bg-neutro/60 font-semibold text-azul">
                                    <td colspan="2" class="px-2.5 py-1.5 text-xs">ACTIVIDADES DE OPERACIÓN</td>
                                </tr>
                                <tr>
                                    <td class="px-2.5 py-2">Cobros recibidos de clientes (ventas y envíos)</td>
                                    <td class="px-2.5 py-2 text-right text-emerald-700">${{ number_format($flu['cobros_clientes'], 2) }}</td>
                                </tr>
                                <tr>
                                    <td class="px-2.5 py-2">Pagos en efectivo de gastos operativos y proveedores</td>
                                    <td class="px-2.5 py-2 text-right text-rose-700">(${{ number_format(abs($flu['pagos_operativos']), 2) }})</td>
                                </tr>
                                <tr class="font-semibold text-azul">
                                    <td class="px-2.5 py-2">Flujo neto procedente de actividades de operación</td>
                                    <td class="px-2.5 py-2 text-right">
                                        {{ $flu['flujo_operacion'] < 0 ? '-$' . number_format(abs($flu['flujo_operacion']), 2) : '$' . number_format($flu['flujo_operacion'], 2) }}
                                    </td>
                                </tr>

                                <tr>
                                    <td class="px-2.5 py-2">Flujo neto de actividades de inversión</td>
                                    <td class="px-2.5 py-2 text-right">${{ number_format($flu['flujo_inversion'], 2) }}</td>
                                </tr>
                                <tr>
                                    <td class="px-2.5 py-2">Flujo neto de actividades de financiamiento</td>
                                    <td class="px-2.5 py-2 text-right">${{ number_format($flu['flujo_financiamiento'], 2) }}</td>
                                </tr>

                                <tr class="bg-azul-100/40 font-semibold text-azul">
                                    <td class="px-2.5 py-2">Aumento (disminución) neto de efectivo</td>
                                    <td class="px-2.5 py-2 text-right">
                                        {{ $flu['variacion_neta'] < 0 ? '-$' . number_format(abs($flu['variacion_neta']), 2) : '$' . number_format($flu['variacion_neta'], 2) }}
                                    </td>
                                </tr>
                                <tr>
                                    <td class="px-2.5 py-2">(+) Efectivo y equivalentes al inicio del período</td>
                                    <td class="px-2.5 py-2 text-right">${{ number_format($flu['efectivo_inicial'], 2) }}</td>
                                </tr>
                                <tr class="bg-aqua-100/70 text-base font-semibold text-azul-900">
                                    <td class="px-2.5 py-3">EFECTIVO Y EQUIVALENTES AL FINAL DEL PERÍODO</td>
                                    <td class="px-2.5 py-3 text-right">${{ number_format($flu['efectivo_final'], 2) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    {{-- Conciliación Método Indirecto --}}
                    <div>
                        <h3 class="border-b border-linea pb-1.5 text-sm font-semibold text-azul">Conciliación (Método Indirecto)</h3>
                        <table class="mt-2 w-full border-collapse text-sm tabular-nums">
                            <tbody class="divide-y divide-linea">
                                <tr>
                                    <td class="px-2.5 py-2">Resultado neto del período</td>
                                    <td class="px-2.5 py-2 text-right">
                                        {{ $flu['indirecto']['resultado_periodo'] < 0 ? '-$' . number_format(abs($flu['indirecto']['resultado_periodo']), 2) : '$' . number_format($flu['indirecto']['resultado_periodo'], 2) }}
                                    </td>
                                </tr>
                                <tr>
                                    <td class="px-2.5 py-2">(+) Depreciación del período (partida sin salida de efectivo)</td>
                                    <td class="px-2.5 py-2 text-right">${{ number_format($flu['indirecto']['depreciacion'], 2) }}</td>
                                </tr>
                                <tr>
                                    <td class="px-2.5 py-2">Disminución (aumento) en inventarios (1104)</td>
                                    <td class="px-2.5 py-2 text-right">${{ number_format($flu['indirecto']['variacion_inventario'], 2) }}</td>
                                </tr>
                                <tr>
                                    <td class="px-2.5 py-2">Aumento (disminución) en pasivos operativos (2101–2102)</td>
                                    <td class="px-2.5 py-2 text-right">${{ number_format($flu['indirecto']['variacion_pasivo_corriente'], 2) }}</td>
                                </tr>
                                <tr class="bg-aqua-100/70 font-semibold text-azul-900">
                                    <td class="px-2.5 py-3">Flujo neto de operación conciliado</td>
                                    <td class="px-2.5 py-3 text-right">${{ number_format($flu['flujo_operacion'], 2) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        </div>
    </div>

    <script>
        document.addEventListener("DOMContentLoaded", function () {
            const buttons = document.querySelectorAll(".ef-tab-btn");
            const panels = document.querySelectorAll("[data-ef-panel]");
            const btnExcel = document.getElementById("btn-export-excel");
            const btnCsv = document.getElementById("btn-export-csv");

            function actualizarEnlacesExportacion(estado) {
                [btnExcel, btnCsv].forEach((link) => {
                    if (!link) return;
                    const url = new URL(link.href);
                    url.searchParams.set("estado", estado);
                    link.href = url.toString();
                });
            }

            buttons.forEach((btn) => {
                btn.addEventListener("click", () => {
                    const target = btn.getAttribute("data-ef-tab");

                    buttons.forEach((b) => {
                        b.classList.remove("bg-azul", "text-blanco", "font-semibold");
                        b.classList.add("border", "border-linea", "bg-blanco", "text-azul", "font-medium");
                    });
                    btn.classList.remove("border", "border-linea", "bg-blanco", "text-azul", "font-medium");
                    btn.classList.add("bg-azul", "text-blanco", "font-semibold");

                    panels.forEach((panel) => {
                        if (target === "todos" || panel.getAttribute("data-ef-panel") === target) {
                            panel.classList.remove("hidden");
                        } else {
                            panel.classList.add("hidden");
                        }
                    });

                    actualizarEnlacesExportacion(target);
                });
            });
        });
    </script>
@endsection