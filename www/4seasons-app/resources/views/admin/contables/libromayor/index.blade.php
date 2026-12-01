@extends('layouts.app')

@section('title', '4Seasons | Libro Mayor')

@section('content')
    <div id="libro-mayor-app" class="mx-auto max-w-6xl px-4 pt-6 pb-20 sm:px-6 lg:px-8">
        {{-- Encabezado exclusivo para impresión / PDF --}}
        <div class="mb-6 hidden items-center justify-between border-b-2 border-azul pb-4 print:flex">
            <div class="flex items-center gap-4">
                <img src="{{ asset('images/marca/4seasons-logo.svg') }}"
                     alt="4Seasons"
                     class="lm-logo-print h-12 w-auto" />
                <div>
                    <p class="text-xs font-semibold tracking-wider text-aqua-600 uppercase">
                        Contabilidad General · Registro Oficial
                    </p>
                    <h2 class="text-xl font-bold text-azul">
                        {{ $empresa->nombre ?? '4Seasons' }} — Libro Mayor
                    </h2>
                    <p class="text-xs text-tinta-suave">
                        {{ $empresa->giro ?? 'Comercialización de prendas de vestir y accesorios' }}
                    </p>
                </div>
            </div>
            <div class="text-right text-xs text-azul">
                <p class="font-semibold">Libro Mayor Analítico</p>
                <p>
                    Período: <strong>{{ \Illuminate\Support\Carbon::parse($mayor['fecha_inicio'])->format('d/m/Y') }}</strong>
                    al <strong>{{ \Illuminate\Support\Carbon::parse($mayor['fecha_corte'])->format('d/m/Y') }}</strong>
                </p>
                <p>Moneda: Dólares (USD)</p>
            </div>
        </div>

        {{-- Encabezado principal en pantalla --}}
        <div class="mb-8 flex flex-wrap items-end justify-between gap-4 border-b border-linea pb-6 print:hidden">
            <div>
                <p class="text-sm font-medium text-aqua-600">
                    Contabilidad General · Folios Analíticos
                </p>
                <h1 class="mt-1 text-3xl font-semibold tracking-[-0.02em] text-azul">
                    Libro Mayor
                </h1>
                <p class="mt-1 text-sm text-tinta-suave">
                    Movimientos cronológicos y saldos corridos por cuenta del
                    <strong class="text-azul">{{ \Illuminate\Support\Carbon::parse($mayor['fecha_inicio'])->format('d/m/Y') }}</strong>
                    al
                    <strong class="text-azul">{{ \Illuminate\Support\Carbon::parse($mayor['fecha_corte'])->format('d/m/Y') }}</strong>
                </p>
            </div>

            {{-- Exportaciones e impresión --}}
            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('public.libro-mayor.excel', request()->query()) }}"
                   class="inline-flex h-10 items-center gap-1.5 rounded-marca-sm bg-emerald-700 px-3.5 text-sm font-medium text-blanco transition hover:bg-emerald-800">
                    Excel (.xlsx)
                </a>

                <a href="{{ route('public.libro-mayor.csv', request()->query()) }}"
                   class="inline-flex h-10 items-center gap-1.5 rounded-marca-sm border border-emerald-700/40 bg-emerald-50 px-3.5 text-sm font-medium text-emerald-800 transition hover:bg-emerald-100">
                    CSV
                </a>

                <button type="button"
                        id="btn-lm-print"
                        class="inline-flex h-10 cursor-pointer items-center gap-1.5 rounded-marca-sm border border-azul/30 bg-blanco px-3.5 text-sm font-medium text-azul transition hover:border-azul">
                    Imprimir / PDF
                </button>
            </div>
        </div>

        {{-- Panel de Filtros --}}
        <form method="GET"
              action="{{ route('public.libro-mayor.index') }}"
              class="mb-8 rounded-marca border border-linea bg-blanco p-5 shadow-xs print:hidden">
            <div class="grid grid-cols-1 items-end gap-4 sm:grid-cols-2 lg:grid-cols-12">
                <div class="lg:col-span-4">
                    <label for="cuenta_id" class="mb-1 block text-xs font-medium text-azul">
                        Cuenta contable
                    </label>
                    <select id="cuenta_id"
                            name="cuenta_id"
                            class="h-10 w-full rounded-marca-sm border border-linea bg-blanco px-3 text-sm text-azul focus:border-aqua focus:outline-none">
                        <option value="">Todas las cuentas del catálogo ({{ $mayor['cuentas_catalogo']->count() }})</option>
                        @foreach ($mayor['cuentas_catalogo'] as $c)
                            <option value="{{ $c->id }}" @selected($mayor['cuenta_id'] === $c->id)>
                                {{ $c->codigo }} — {{ $c->cuenta }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-2">
                    <label for="fecha_inicio" class="mb-1 block text-xs font-medium text-azul">
                        Fecha inicio
                    </label>
                    <input type="date"
                           id="fecha_inicio"
                           name="fecha_inicio"
                           value="{{ $mayor['fecha_inicio'] }}"
                           class="h-10 w-full rounded-marca-sm border border-linea bg-blanco px-3 text-sm text-azul focus:border-aqua focus:outline-none" />
                </div>

                <div class="lg:col-span-2">
                    <label for="fecha_corte" class="mb-1 block text-xs font-medium text-azul">
                        Fecha fin
                    </label>
                    <input type="date"
                           id="fecha_corte"
                           name="fecha_corte"
                           value="{{ $mayor['fecha_corte'] }}"
                           class="h-10 w-full rounded-marca-sm border border-linea bg-blanco px-3 text-sm text-azul focus:border-aqua focus:outline-none" />
                </div>

                <div class="lg:col-span-2">
                    <label class="flex h-10 cursor-pointer items-center gap-2 rounded-marca-sm border border-linea bg-neutro/50 px-3 text-xs font-medium text-azul">
                        <input type="checkbox"
                               name="solo_actividad"
                               value="1"
                               @checked($mayor['solo_con_actividad'])
                               class="rounded border-linea text-azul focus:ring-aqua" />
                        <span>Solo con saldo/mov.</span>
                    </label>
                </div>

                <div class="flex gap-2 lg:col-span-2">
                    <button type="submit"
                            class="h-10 flex-1 cursor-pointer rounded-marca-sm bg-azul px-4 text-sm font-medium text-blanco hover:bg-azul-700">
                        Filtrar
                    </button>
                    @if (request()->hasAny(['cuenta_id', 'fecha_inicio', 'fecha_corte', 'solo_actividad']))
                        <a href="{{ route('public.libro-mayor.index') }}"
                           title="Limpiar filtros"
                           class="inline-flex h-10 items-center justify-center rounded-marca-sm border border-linea px-3 text-xs font-medium text-tinta-suave hover:border-azul hover:text-azul">
                            Limpiar
                        </a>
                    @endif
                </div>
            </div>

            {{-- Buscador rápido en vivo y controles de acordeón --}}
            <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-linea pt-4">
                <div class="relative w-full sm:w-80">
                    <input type="search"
                           id="lm-buscador-rapido"
                           placeholder="Buscar código, cuenta o concepto en pantalla..."
                           class="h-9 w-full rounded-marca-sm border border-linea bg-neutro/40 px-3 text-xs text-azul placeholder:text-tinta-suave focus:border-aqua focus:bg-blanco focus:outline-none" />
                </div>

                <div class="flex items-center gap-2 text-xs">
                    <button type="button"
                            id="btn-lm-expandir"
                            class="cursor-pointer rounded-marca-sm border border-linea px-3 py-1.5 font-medium text-azul hover:border-azul">
                        Expandir todos
                    </button>
                    <button type="button"
                            id="btn-lm-colapsar"
                            class="cursor-pointer rounded-marca-sm border border-linea px-3 py-1.5 font-medium text-azul hover:border-azul">
                        Colapsar todos
                    </button>
                </div>
            </div>
        </form>

        {{-- Tarjetas resumen de control del Libro Mayor --}}
        <div class="mb-8 grid grid-cols-2 gap-4 sm:grid-cols-4">
            <div class="rounded-marca border border-linea bg-blanco p-4">
                <span class="text-xs font-medium text-tinta-suave">Folios Mostrados</span>
                <p class="mt-1 text-xl font-semibold text-azul tabular-nums">
                    {{ $mayor['total_folios'] }} <span class="text-xs font-normal text-tinta-suave">cuentas</span>
                </p>
            </div>

            <div class="rounded-marca border border-linea bg-blanco p-4">
                <span class="text-xs font-medium text-tinta-suave">Total Cargos (Debe)</span>
                <p class="mt-1 text-xl font-semibold text-azul tabular-nums">
                    ${{ number_format($mayor['total_cargos'], 2) }}
                </p>
            </div>

            <div class="rounded-marca border border-linea bg-blanco p-4">
                <span class="text-xs font-medium text-tinta-suave">Total Abonos (Haber)</span>
                <p class="mt-1 text-xl font-semibold text-azul tabular-nums">
                    ${{ number_format($mayor['total_abonos'], 2) }}
                </p>
            </div>

            <div class="rounded-marca border border-linea bg-blanco p-4">
                <span class="text-xs font-medium text-tinta-suave">Verificación Sumas Iguales</span>
                @if ($mayor['cuadra_mayor'] || $mayor['cuenta_id'])
                    <p class="mt-1 text-sm font-semibold text-emerald-700">
                        {{ $mayor['cuenta_id'] ? 'Folio individual filtrado' : '✔ Debe = Haber Cuadrado' }}
                    </p>
                @else
                    <p class="mt-1 text-sm font-semibold text-rose-700">
                        ⚠ Diferencia en cargos/abonos
                    </p>
                @endif
            </div>
        </div>

        {{-- Listado de Folios del Libro Mayor --}}
        <div id="lm-folios-container" class="space-y-6">
            @forelse ($mayor['folios'] as $folio)
                <article class="lm-folio-card overflow-hidden rounded-marca border border-linea bg-blanco shadow-xs"
                         data-search="{{ strtolower($folio['codigo'] . ' ' . $folio['cuenta'] . ' ' . $folio['tipocuenta']) }}">
                    {{-- Cabecera del Folio --}}
                    <header class="lm-folio-header flex flex-wrap items-center justify-between gap-3 bg-azul px-5 py-3.5 text-blanco">
                        <div class="flex items-center gap-3">
                            <span class="rounded bg-aqua px-2.5 py-1 font-mono text-xs font-bold text-azul-900">
                                {{ $folio['codigo'] }}
                            </span>
                            <div>
                                <h2 class="text-base font-semibold leading-snug">
                                    {{ $folio['cuenta'] }}
                                </h2>
                                <p class="text-xs text-azul-100">
                                    {{ $folio['tipocuenta'] }} · Naturaleza: <strong>{{ $folio['tiposaldo'] }}</strong>
                                    @if ($folio['es_reguladora'])
                                        · <span class="underline">Cuenta Reguladora</span>
                                    @endif
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center gap-4">
                            <div class="text-right tabular-nums">
                                <span class="block text-[11px] text-azul-100">Saldo al cierre</span>
                                <span class="text-base font-semibold">
                                    {{ $folio['saldo_final'] < 0 ? '-$' . number_format(abs($folio['saldo_final']), 2) : '$' . number_format($folio['saldo_final'], 2) }}
                                </span>
                            </div>

                            <button type="button"
                                    class="lm-toggle-btn cursor-pointer rounded border border-blanco/25 px-2.5 py-1 text-xs text-blanco hover:bg-blanco/10 print:hidden"
                                    aria-expanded="true">
                                Ocultar
                            </button>
                        </div>
                    </header>

                    {{-- Tabla de movimientos del Folio --}}
                    <div class="lm-folio-body overflow-x-auto">
                        <table class="w-full border-collapse text-sm tabular-nums">
                            <thead class="bg-neutro text-left text-xs font-semibold text-azul">
                                <tr>
                                    <th class="w-28 px-4 py-2.5">Fecha</th>
                                    <th class="w-24 px-4 py-2.5">Asiento</th>
                                    <th class="w-36 px-4 py-2.5">Documento</th>
                                    <th class="px-4 py-2.5">Concepto / Descripción</th>
                                    <th class="w-32 px-4 py-2.5 text-right">Debe (Cargo)</th>
                                    <th class="w-32 px-4 py-2.5 text-right">Haber (Abono)</th>
                                    <th class="w-36 px-4 py-2.5 text-right">Saldo</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-linea">
                                {{-- Fila de Saldo Inicial --}}
                                <tr class="bg-neutro/40 text-xs font-medium text-tinta-suave">
                                    <td class="px-4 py-2">—</td>
                                    <td class="px-4 py-2">—</td>
                                    <td class="px-4 py-2">Apertura</td>
                                    <td class="px-4 py-2 italic">Saldo inicial al {{ \Illuminate\Support\Carbon::parse($mayor['fecha_inicio'])->format('d/m/Y') }}</td>
                                    <td class="px-4 py-2 text-right">—</td>
                                    <td class="px-4 py-2 text-right">—</td>
                                    <td class="px-4 py-2 text-right font-semibold text-azul">
                                        {{ $folio['saldo_apertura'] < 0 ? '-$' . number_format(abs($folio['saldo_apertura']), 2) : '$' . number_format($folio['saldo_apertura'], 2) }}
                                    </td>
                                </tr>

                                @forelse ($folio['movimientos'] as $mov)
                                    <tr class="lm-mov-row hover:bg-aqua-100/20">
                                        <td class="px-4 py-2.5 text-xs text-tinta-suave">{{ $mov['fecha'] }}</td>
                                        <td class="px-4 py-2.5">
                                            <span class="rounded bg-azul-100/60 px-2 py-0.5 font-mono text-xs font-medium text-azul">
                                                #{{ $mov['asiento'] }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-2.5 text-xs">
                                            <span class="font-medium text-azul">{{ $mov['numerodocumento'] }}</span>
                                            <span class="block text-[11px] text-tinta-suave">{{ $mov['tipodocumento'] }}</span>
                                        </td>
                                        <td class="px-4 py-2.5 text-azul">{{ $mov['concepto'] }}</td>
                                        <td class="px-4 py-2.5 text-right {{ $mov['cargo'] > 0 ? 'font-medium text-azul' : 'text-tinta-suave' }}">
                                            {{ $mov['cargo'] > 0 ? '$' . number_format($mov['cargo'], 2) : '$0.00' }}
                                        </td>
                                        <td class="px-4 py-2.5 text-right {{ $mov['abono'] > 0 ? 'font-medium text-azul' : 'text-tinta-suave' }}">
                                            {{ $mov['abono'] > 0 ? '$' . number_format($mov['abono'], 2) : '$0.00' }}
                                        </td>
                                        <td class="px-4 py-2.5 text-right font-semibold {{ $mov['saldo_corrido'] < 0 ? 'text-rose-700' : 'text-azul' }}">
                                            {{ $mov['saldo_corrido'] < 0 ? '-$' . number_format(abs($mov['saldo_corrido']), 2) : '$' . number_format($mov['saldo_corrido'], 2) }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="px-4 py-4 text-center text-xs text-tinta-suave">
                                            Sin movimientos registrados en el rango de fechas seleccionado.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                            <tfoot>
                                <tr class="bg-aqua-100/60 font-semibold text-azul-900">
                                    <td colspan="4" class="px-4 py-2.5 text-xs uppercase">
                                        Totales del folio ({{ $folio['movimientos']->count() }} {{ $folio['movimientos']->count() === 1 ? 'movimiento' : 'movimientos' }})
                                    </td>
                                    <td class="px-4 py-2.5 text-right">${{ number_format($folio['total_cargos'], 2) }}</td>
                                    <td class="px-4 py-2.5 text-right">${{ number_format($folio['total_abonos'], 2) }}</td>
                                    <td class="px-4 py-2.5 text-right">
                                        {{ $folio['saldo_final'] < 0 ? '-$' . number_format(abs($folio['saldo_final']), 2) : '$' . number_format($folio['saldo_final'], 2) }}
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </article>
            @empty
                <div class="rounded-marca border border-linea bg-blanco p-10 text-center">
                    <p class="text-base font-medium text-azul">No se encontraron cuentas para los filtros seleccionados.</p>
                    <p class="mt-1 text-sm text-tinta-suave">Prueba ampliando el rango de fechas o desmarcando "Solo con saldo/mov."</p>
                </div>
            @endforelse
        </div>
    </div>
@endsection