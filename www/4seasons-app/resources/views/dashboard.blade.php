@extends('layouts.app')

@section('title', '4Seasons | Tablero de evaluación económica')

@section('content')
    <div class="mx-auto max-w-6xl px-4 pt-6 pb-24 sm:px-6 lg:px-8">

        <div class="flex flex-wrap items-end justify-between gap-x-8 gap-y-5 border-b border-linea pb-8">
            <div class="min-w-0 max-w-3xl">
                <h1 class="text-3xl leading-tight font-semibold tracking-[-0.02em] text-azul sm:text-4xl">
                    {{ $empresa->nombre ?? '4Seasons' }}: evaluación económica de inversiones
                </h1>
                @if ($empresa?->giro)
                    <p class="mt-2 text-[15px] text-tinta-suave">{{ $empresa->giro }}</p>
                @endif
                <p class="mt-1 text-sm text-tinta-suave">
                    Proyecto Integrador UES-FMO, Sistemas Contables e Ingeniería Económica
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('inicio') }}" class="btn btn-fantasma">
                    <x-icono nombre="flecha-izq" class="size-4" />
                    Inicio
                </a>
                <a href="{{ route('reemplazo') }}" class="btn btn-secundario">
                    Reemplazo y vida económica
                </a>
                @if (auth()->check() && auth()->user()->role === \App\Enums\UserRole::ADMIN)
                    <a href="{{ url('/admin') }}" class="btn btn-secundario">
                        Panel admin
                        <x-icono nombre="flecha-der" class="size-4" />
                    </a>
                @endif
            </div>
        </div>

        @if (count($resultados) > 0)
            {{-- Banner dinámico de Recomendación del Sistema --}}
            <section id="recomendacion-banner" role="status" aria-labelledby="titulo-recomendacion"
                     class="mt-8 rounded-marca-lg bg-azul px-6 py-7 text-blanco sm:px-10 sm:py-9">
                <h2 id="titulo-recomendacion" class="text-[15px] font-medium text-azul-100">Recomendación del sistema</h2>
                <p id="recomendacion-criterio" class="mt-2 max-w-3xl text-lg leading-relaxed text-azul-100">
                    @if ($mejor_opcion)
                        Según el criterio de <strong class="font-semibold text-blanco">{{ $criterio_recomendacion }}</strong>, la opción más viable económicamente es:
                    @else
                        Bajo los parámetros actuales ({{ $criterio_recomendacion }}), ninguna alternativa alcanza viabilidad económica positiva:
                    @endif
                </p>
                <p id="recomendacion-nombre" class="mt-4 text-3xl leading-tight font-semibold [overflow-wrap:normal] text-aqua hyphens-none sm:text-4xl">
                    {{ $mejor_opcion ?? 'Sin alternativa viable (VPN ≤ 0)' }}
                </p>
            </section>

            {{-- Tabla Comparativa Resumen + Aviso de Horizonte Común T (Ecuación 9.6) --}}
            <section aria-labelledby="titulo-comparativa"
                     class="mt-8 rounded-marca-lg border border-linea bg-blanco p-6 sm:p-8">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <h2 id="titulo-comparativa" class="text-xl font-semibold text-azul">
                            Matriz comparativa de alternativas
                        </h2>
                        <p class="mt-1 text-sm text-tinta-suave" id="subtitulo-comparativa">
                            @if ($modo_flujos_netos_global)
                                Modo Flujos Netos (Ecuación 9.4): se selecciona la alternativa con mayor BAUE positivo y VPN &gt; 0.
                            @else
                                Modo Solo Costos (Ecuación 9.4): se selecciona la alternativa con menor desembolso anual equivalente (CAUE).
                            @endif
                        </p>
                    </div>
                </div>

                <div id="aviso-horizonte-comun"
                     class="{{ $vidas_diferentes ? 'flex' : 'hidden' }} aviso mt-5 border border-aviso/30 bg-aviso-100 text-azul">
                    <x-icono nombre="alerta" class="mt-0.5 size-5 text-aviso" />
                    <div class="text-sm leading-relaxed">
                        <strong class="font-semibold text-azul">Homogenización de vidas útiles aplicada (Ecuación 9.6):</strong>
                        Al comparar alternativas con distinta vida útil, los indicadores comparativos se evalúan en el horizonte común
                        <strong class="font-semibold text-azul">T = <span id="horizonte-comun-val">{{ $horizonte_comun }}</span> años</strong>,
                        recalculando el valor de salvamento truncado mediante
                        <code class="rounded bg-blanco/80 px-1.5 py-0.5 text-xs font-semibold text-azul">VS_T = I_0 - [(I_0 - VS_n) / n] × T</code>.
                    </div>
                </div>

                <div class="mt-5 overflow-x-auto rounded-marca border border-linea">
                    <table class="w-full min-w-[52rem] border-collapse text-right text-sm tabular-nums">
                        <thead class="border-b border-linea bg-neutro text-xs text-tinta-suave">
                            <tr>
                                <th scope="col" class="px-4 py-3 text-left font-medium">Alternativa</th>
                                <th scope="col" class="px-4 py-3 font-medium">Horizonte</th>
                                <th scope="col" class="px-4 py-3 font-medium">VS aplicado</th>
                                <th scope="col" class="px-4 py-3 font-medium" id="th-comp-caue">
                                    {{ $modo_flujos_netos_global ? 'BAUE comp.' : 'CAUE comp.' }}
                                </th>
                                <th scope="col" class="px-4 py-3 font-medium">VPN comp.</th>
                                <th scope="col" class="px-4 py-3 font-medium">TIR comp.</th>
                                <th scope="col" class="px-4 py-3 font-medium">RCB comp.</th>
                                <th scope="col" class="px-4 py-3 text-right font-medium">Dictamen</th>
                            </tr>
                        </thead>
                        <tbody id="comparativa-global-tbody" class="divide-y divide-linea bg-blanco">
                            @foreach ($resultados as $resComp)
                                @php
                                    $altComp = $resComp['objeto'];
                                    $comp = $resComp['comparativa'];
                                    $esGanadora = $mejor_alternativa_id === $altComp->id;
                                @endphp
                                <tr class="{{ $esGanadora ? 'bg-aqua-100/45 font-medium' : '' }}">
                                    <th scope="row" class="px-4 py-3 text-left font-semibold text-azul">
                                        {{ $altComp->nombre }}
                                    </th>
                                    <td class="px-4 py-3 text-tinta-suave">
                                        @if ($comp['truncado'])
                                            {{ $altComp->vida_util_anios }} → <strong class="font-semibold text-azul">{{ $comp['horizonte_eval'] }} años</strong>
                                        @else
                                            {{ $comp['horizonte_eval'] }} años
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        ${{ number_format((float) $comp['vs_aplicado'], 2, '.', '') }}
                                        @if ($comp['truncado'])
                                            <span class="block text-[11px] font-medium text-aviso">VS_T (Ec. 9.6)</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 font-semibold text-azul">
                                        ${{ number_format((float) $comp['caue'], 2, '.', '') }}
                                    </td>
                                    <td class="px-4 py-3 font-semibold {{ $comp['vpn'] >= 0 ? 'text-exito' : 'text-peligro' }}">
                                        ${{ number_format((float) $comp['vpn'], 2, '.', '') }}
                                    </td>
                                    <td class="px-4 py-3">
                                        @if ($comp['tir'] !== 'N/A')
                                            {{ number_format((float) $comp['tir'], 2, '.', '') }}%
                                        @else
                                            N/A
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 font-medium text-aqua-600">
                                        {{ number_format((float) $comp['bc'], 2, '.', '') }}
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        @if ($esGanadora)
                                            <span class="inline-flex items-center gap-1 rounded-full bg-aqua px-2.5 py-1 text-xs font-semibold text-azul-900">
                                                <x-icono nombre="check" class="size-3.5" />
                                                Recomendada
                                            </span>
                                        @elseif ($modo_flujos_netos_global && $comp['vpn'] <= 0)
                                            <span class="inline-flex items-center gap-1 rounded-full bg-peligro-100 px-2.5 py-1 text-xs font-semibold text-peligro">
                                                No viable
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 rounded-full bg-neutro px-2.5 py-1 text-xs font-medium text-tinta-suave">
                                                Alternativa secundaria
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif

        <div class="mt-10 space-y-10">
            @forelse ($resultados as $res)
                @php
                    /** @var \App\Models\AlternativaInversion $alt */
                    $alt = $res['objeto'];
                    $tasaIsr = (float) ($alt->empresa?->tasa_impuesto ?? $empresa?->tasa_impuesto ?? 30.00);
                    $esRecomendada = $mejor_alternativa_id === $alt->id;
                    $porcentajeSensInicial = number_format((float) ($alt->porcentaje_sensibilidad ?? 10.0), 2, '.', '');
                    $fmtVarPct = static function ($valor): string {
                        $f6 = number_format((float) $valor, 6, '.', '');

                        return preg_match('/\.\d{2}[1-9]/', $f6) ? rtrim($f6, '0') : number_format((float) $valor, 2, '.', '');
                    };
                    $defaultsSimulador = [
                        'inversion' => number_format((float) $alt->inversion_inicial, 2, '.', ''),
                        'ingreso' => number_format((float) $alt->ingreso_anual, 2, '.', ''),
                        'costo' => number_format((float) $alt->costo_operativo_anual, 2, '.', ''),
                        'vida' => (int) $alt->vida_util_anios,
                        'metodo_dep' => 'LR',
                        'sensibilidad' => $porcentajeSensInicial,
                        'varianzas' => collect($res['varianzas'])->mapWithKeys(fn ($v, $anio) => [
                            $anio => [
                                'ingreso' => $fmtVarPct($v['varianza_ingreso_pct']),
                                'costo' => $fmtVarPct($v['varianza_costo_pct']),
                            ],
                        ])->all(),
                    ];
                    $flujosPorAnio = collect($res['flujo_caja'])->keyBy('anio');
                    $sens = $res['sensibilidad'];
                    $factores = $res['factores'];
                    $proforma = $res['proforma'];
                @endphp

                <article id="card-alt-{{ $alt->id }}"
                         data-alt-id="{{ $alt->id }}"
                         data-alt-nombre="{{ $alt->nombre }}"
                         aria-labelledby="titulo-alt-{{ $alt->id }}"
                         @class([
                             'min-w-0 overflow-hidden rounded-marca-lg bg-blanco',
                             'border-2 border-aqua' => $esRecomendada,
                             'border border-linea' => ! $esRecomendada,
                         ])>
                    <header class="bg-azul px-6 py-6 text-blanco sm:px-8">
                        <div class="min-w-0 max-w-3xl">
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
                                <h2 id="titulo-alt-{{ $alt->id }}" class="text-2xl leading-tight font-semibold">{{ $alt->nombre }}</h2>
                                <span id="badge-recomendada-{{ $alt->id }}"
                                      class="{{ $esRecomendada ? 'inline-flex' : 'hidden' }} items-center gap-1.5 rounded-full bg-aqua px-3 py-1 text-sm font-medium text-azul-900">
                                    <x-icono nombre="check" class="size-4" />
                                    Opción recomendada
                                </span>
                            </div>
                            <p class="mt-2 text-[15px] leading-relaxed text-azul-100">{{ $alt->descripcion }}</p>
                        </div>
                    </header>

                    <div class="space-y-10 p-6 sm:p-8">
                        <dl class="grid grid-cols-2 gap-px overflow-hidden rounded-marca border border-linea bg-linea lg:grid-cols-4">
                            <div class="min-w-0 bg-blanco px-5 py-5">
                                <dt id="caue-label-{{ $alt->id }}" class="text-sm text-tinta-suave">
                                    {{ $res['es_flujos_netos'] ? 'BAUE (CAUE neto)' : 'CAUE (solo costos)' }}
                                </dt>
                                <dd class="mt-1 text-2xl font-semibold break-all text-azul tabular-nums sm:text-3xl">
                                    $<span id="caue-val-{{ $alt->id }}">{{ number_format((float) $res['caue'], 2, '.', '') }}</span>
                                </dd>
                            </div>

                            <div class="min-w-0 bg-blanco px-5 py-5">
                                <dt class="text-sm text-tinta-suave">VPN (FEDI)</dt>
                                <dd class="mt-1 text-2xl font-semibold break-all text-azul tabular-nums sm:text-3xl">
                                    $<span id="vpn-val-{{ $alt->id }}">{{ number_format((float) $res['vpn'], 2, '.', '') }}</span>
                                </dd>
                            </div>

                            <div class="min-w-0 bg-blanco px-5 py-5">
                                <dt class="text-sm text-tinta-suave">TIR</dt>
                                <dd class="mt-1 text-2xl font-semibold break-all text-azul tabular-nums sm:text-3xl">
                                    <span id="tir-val-{{ $alt->id }}">@if ($res['tir'] !== 'N/A'){{ number_format((float) $res['tir'], 2, '.', '') }}%@else N/A @endif</span>
                                </dd>
                            </div>

                            <div class="min-w-0 bg-blanco px-5 py-5">
                                <dt class="text-sm text-tinta-suave">Relación B/C (RCB)</dt>
                                <dd class="mt-1 text-2xl font-semibold break-all text-aqua-600 tabular-nums sm:text-3xl">
                                    <span id="bc-val-{{ $alt->id }}">{{ number_format((float) $res['bc'], 2, '.', '') }}</span>
                                </dd>
                            </div>
                        </dl>

                        <fieldset id="simulador-{{ $alt->id }}"
                                  data-defaults='@json($defaultsSimulador)'
                                  @guest disabled @endguest
                                  class="min-w-0 rounded-marca bg-neutro p-5 sm:p-6">
                            <legend class="float-left w-full text-base font-semibold text-azul">Simulador de variables</legend>
                            <p class="clear-left pt-1 text-sm text-tinta-suave">Los indicadores, escudo fiscal, comparativa y flujos anuales se recalculan en tiempo real sin alterar la base de datos.</p>

                            <div class="mt-5 grid gap-x-5 gap-y-4 sm:grid-cols-2 lg:grid-cols-5">
                                <div class="min-w-0">
                                    <label for="inv-{{ $alt->id }}" class="etiqueta text-sm whitespace-nowrap">Inversión</label>
                                    <div class="campo-unidad">
                                        <span>$</span>
                                        <input
                                            type="number"
                                            min="0"
                                            step="0.01"
                                            id="inv-{{ $alt->id }}"
                                            value="{{ number_format((float) $alt->inversion_inicial, 2, '.', '') }}"
                                            data-id="{{ $alt->id }}"
                                            class="calc-trigger campo font-medium tabular-nums"
                                        />
                                    </div>
                                </div>

                                <div class="min-w-0">
                                    <label for="ing-{{ $alt->id }}" class="etiqueta text-sm whitespace-nowrap">Ingreso o ahorro</label>
                                    <div class="campo-unidad">
                                        <span>$</span>
                                        <input
                                            type="number"
                                            min="0"
                                            step="0.01"
                                            id="ing-{{ $alt->id }}"
                                            value="{{ number_format((float) $alt->ingreso_anual, 2, '.', '') }}"
                                            data-id="{{ $alt->id }}"
                                            class="calc-trigger campo font-medium tabular-nums"
                                        />
                                    </div>
                                </div>

                                <div class="min-w-0">
                                    <label for="costo-{{ $alt->id }}" class="etiqueta text-sm whitespace-nowrap">Costo anual</label>
                                    <div class="campo-unidad">
                                        <span>$</span>
                                        <input
                                            type="number"
                                            min="0"
                                            step="0.01"
                                            id="costo-{{ $alt->id }}"
                                            value="{{ number_format((float) $alt->costo_operativo_anual, 2, '.', '') }}"
                                            data-id="{{ $alt->id }}"
                                            class="calc-trigger campo font-medium tabular-nums"
                                        />
                                    </div>
                                </div>

                                <div class="min-w-0">
                                    <label for="vida-{{ $alt->id }}" class="etiqueta text-sm whitespace-nowrap">Vida útil</label>
                                    <div class="campo-unidad">
                                        <input
                                            type="number"
                                            min="1"
                                            max="50"
                                            id="vida-{{ $alt->id }}"
                                            value="{{ $alt->vida_util_anios }}"
                                            data-id="{{ $alt->id }}"
                                            class="calc-trigger calc-vida campo font-medium tabular-nums"
                                        />
                                        <span>años</span>
                                    </div>
                                </div>

                                <div class="min-w-0 sm:col-span-2 lg:col-span-1">
                                    <label for="dep-metodo-{{ $alt->id }}" class="etiqueta text-sm whitespace-nowrap">Escudo depreciación</label>
                                    <select id="dep-metodo-{{ $alt->id }}"
                                            data-id="{{ $alt->id }}"
                                            class="calc-select campo font-medium">
                                        <option value="LR" selected>Línea recta (LR)</option>
                                        <option value="SDA">Suma dígitos (SDA)</option>
                                    </select>
                                </div>
                            </div>

                            <div class="mt-6 border-t border-linea/80 pt-5">
                                <div class="flex flex-wrap items-center justify-between gap-3">
                                    <div>
                                        <h3 class="text-sm font-semibold text-azul">Varianzas anuales por año (flujos variables)</h3>
                                        <p class="mt-0.5 text-xs text-tinta-suave">0% = Sin varianza. Muestra el Flujo Neto Después de Impuestos (FNE) exacto de cada año.</p>
                                    </div>
                                    <button type="button"
                                            data-id="{{ $alt->id }}"
                                            class="btn-reset-simulador btn btn-secundario btn-chico">
                                        Restablecer simulación
                                    </button>
                                </div>

                                <div class="mt-3 overflow-x-auto rounded-marca border border-linea bg-blanco">
                                    <table class="w-full min-w-[46rem] border-collapse text-left text-sm">
                                        <thead class="border-b border-linea bg-neutro/60 text-xs text-tinta-suave">
                                            <tr>
                                                <th scope="col" class="w-24 px-3 py-2.5 pl-4 font-medium">Año</th>
                                                <th scope="col" class="w-40 px-3 py-2.5 font-medium">Var. ingreso (%)</th>
                                                <th scope="col" class="w-40 px-3 py-2.5 font-medium">Var. costo (%)</th>
                                                <th scope="col" class="px-3 py-2.5 text-right font-medium">Ingreso año</th>
                                                <th scope="col" class="px-3 py-2.5 text-right font-medium">Costo + ISR</th>
                                                <th scope="col" class="px-3 py-2.5 pr-4 text-right font-medium">Flujo neto (FNE)</th>
                                            </tr>
                                        </thead>
                                        <tbody id="varianzas-sim-body-{{ $alt->id }}" class="divide-y divide-linea">
                                            @for ($anio = 1; $anio <= $alt->vida_util_anios; $anio++)
                                                @php
                                                    $vAnio = $res['varianzas'][$anio] ?? ['varianza_ingreso_pct' => 0.0, 'varianza_costo_pct' => 0.0];
                                                    $fAnio = $flujosPorAnio->get($anio) ?? ['ingreso' => 0.0, 'costo' => 0.0, 'isr' => 0.0, 'monto' => 0.0];
                                                    $montoAnio = (float) $fAnio['monto'];
                                                    $egresoConIsr = (float) $fAnio['costo'] + (float) ($fAnio['isr'] ?? 0.0);
                                                @endphp
                                                <tr data-anio="{{ $anio }}">
                                                    <th scope="row" class="px-3 py-2 pl-4 font-semibold text-azul tabular-nums">
                                                        Año {{ $anio }}
                                                    </th>
                                                    <td class="px-3 py-2">
                                                        <div class="campo-unidad">
                                                            <input type="number"
                                                                   step="any"
                                                                   min="-100"
                                                                   max="1000"
                                                                   value="{{ $fmtVarPct($vAnio['varianza_ingreso_pct']) }}"
                                                                   data-id="{{ $alt->id }}"
                                                                   data-anio="{{ $anio }}"
                                                                   data-tipo="ingreso"
                                                                   aria-label="Varianza de ingreso año {{ $anio }} de {{ $alt->nombre }}"
                                                                   class="sim-var-input campo campo-compacto tabular-nums" />
                                                            <span>%</span>
                                                        </div>
                                                    </td>
                                                    <td class="px-3 py-2">
                                                        <div class="campo-unidad">
                                                            <input type="number"
                                                                   step="any"
                                                                   min="-100"
                                                                   max="1000"
                                                                   value="{{ $fmtVarPct($vAnio['varianza_costo_pct']) }}"
                                                                   data-id="{{ $alt->id }}"
                                                                   data-anio="{{ $anio }}"
                                                                   data-tipo="costo"
                                                                   aria-label="Varianza de costo año {{ $anio }} de {{ $alt->nombre }}"
                                                                   class="sim-var-input campo campo-compacto tabular-nums" />
                                                            <span>%</span>
                                                        </div>
                                                    </td>
                                                    <td class="px-3 py-2 text-right tabular-nums sim-ing-anio" data-anio="{{ $anio }}">
                                                        ${{ number_format((float) $fAnio['ingreso'], 2, '.', '') }}
                                                    </td>
                                                    <td class="px-3 py-2 text-right tabular-nums sim-cost-anio" data-anio="{{ $anio }}">
                                                        ${{ number_format($egresoConIsr, 2, '.', '') }}
                                                    </td>
                                                    <td class="px-3 py-2 pr-4 text-right font-semibold tabular-nums sim-flujo-anio {{ $montoAnio < 0 ? 'text-peligro' : ($montoAnio > 0 ? 'text-exito' : 'text-tinta-suave') }}" data-anio="{{ $anio }}">
                                                        @if ($montoAnio < 0)
                                                            -${{ number_format(abs($montoAnio), 2, '.', '') }}
                                                        @elseif ($montoAnio > 0)
                                                            +${{ number_format($montoAnio, 2, '.', '') }}
                                                        @else
                                                            $0.00
                                                        @endif
                                                        @if ($anio === $alt->vida_util_anios && (float) $alt->valor_salvamento > 0)
                                                            <span class="block text-[11px] font-normal text-tinta-suave">incl. rescate</span>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endfor
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <input type="hidden" id="tmar-{{ $alt->id }}" value="{{ number_format((float) $alt->tasa_tmar, 2, '.', '') }}" />
                            <input type="hidden" id="salv-{{ $alt->id }}" value="{{ number_format((float) $alt->valor_salvamento, 2, '.', '') }}" />
                            <input type="hidden" id="isr-{{ $alt->id }}" value="{{ number_format($tasaIsr, 2, '.', '') }}" />
                        </fieldset>

                        {{-- Panel Interactivo de Análisis de Sensibilidad --}}
                        <section aria-labelledby="titulo-sens-{{ $alt->id }}"
                                 class="min-w-0 rounded-marca border border-linea bg-blanco p-5 sm:p-6">
                            <div class="flex flex-wrap items-end justify-between gap-4">
                                <div class="max-w-2xl">
                                    <h3 id="titulo-sens-{{ $alt->id }}" class="text-base font-semibold text-azul">
                                        Análisis de sensibilidad (escenarios ceteris paribus)
                                    </h3>
                                    <p class="mt-1 text-sm text-tinta-suave">
                                        Evalúa variaciones porcentuales individuales en ingresos, costos operativos e inversión inicial manteniendo constantes las demás variables.
                                    </p>
                                </div>

                                <div class="w-full sm:w-56">
                                    <label for="sens-pct-{{ $alt->id }}" class="etiqueta text-sm whitespace-nowrap">
                                        Variación de sensibilidad (±%)
                                    </label>
                                    <div class="campo-unidad">
                                        <input
                                            type="number"
                                            min="0.01"
                                            max="100"
                                            step="0.01"
                                            id="sens-pct-{{ $alt->id }}"
                                            value="{{ $porcentajeSensInicial }}"
                                            data-id="{{ $alt->id }}"
                                            @guest disabled @endguest
                                            class="calc-trigger sens-pct-input campo campo-compacto font-medium tabular-nums"
                                        />
                                        <span>%</span>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-5 overflow-x-auto rounded-marca border border-linea">
                                <table class="w-full min-w-[48rem] border-collapse text-right text-sm tabular-nums">
                                    <thead class="border-b border-linea bg-neutro text-xs text-tinta-suave">
                                        <tr>
                                            <th scope="col" class="px-4 py-3 text-left font-medium">Escenario evaluado</th>
                                            <th scope="col" class="px-4 py-3 font-medium" id="sens-th-caue-{{ $alt->id }}">
                                                {{ $res['es_flujos_netos'] ? 'BAUE' : 'CAUE' }}
                                            </th>
                                            <th scope="col" class="px-4 py-3 font-medium">VPN (VAN)</th>
                                            <th scope="col" class="px-4 py-3 font-medium">TIR</th>
                                            <th scope="col" class="px-4 py-3 font-medium">Relación B/C</th>
                                            <th scope="col" class="px-4 py-3 text-right font-medium">Decisión / Viabilidad</th>
                                        </tr>
                                    </thead>
                                    <tbody id="sens-tbody-{{ $alt->id }}" class="divide-y divide-linea bg-blanco">
                                        @foreach ($sens['escenarios'] as $esc)
                                            <tr class="{{ $esc['es_base'] ? 'bg-neutro/55 font-medium' : '' }}">
                                                <th scope="row" class="px-4 py-3 text-left">
                                                    <span class="block font-semibold text-azul">{{ $esc['etiqueta'] }}</span>
                                                    <span class="block text-xs font-normal text-tinta-suave">{{ $esc['detalle'] }}</span>
                                                </th>
                                                <td class="px-4 py-3 text-azul">${{ number_format((float) $esc['caue'], 2, '.', '') }}</td>
                                                <td class="px-4 py-3 font-semibold {{ $esc['vpn'] >= 0 ? 'text-exito' : 'text-peligro' }}">
                                                    {{ $esc['vpn'] < 0 ? '-$' . number_format(abs((float) $esc['vpn']), 2, '.', '') : '$' . number_format((float) $esc['vpn'], 2, '.', '') }}
                                                </td>
                                                <td class="px-4 py-3 text-azul">
                                                    @if ($esc['tir'] !== 'N/A')
                                                        {{ number_format((float) $esc['tir'], 2, '.', '') }}%
                                                    @else
                                                        N/A
                                                    @endif
                                                </td>
                                                <td class="px-4 py-3 font-medium text-aqua-600">{{ number_format((float) $esc['bc'], 2, '.', '') }}</td>
                                                <td class="px-4 py-3 text-right">
                                                    @if ($esc['viable'])
                                                        <span class="inline-flex items-center gap-1 rounded-full bg-exito-100 px-2.5 py-1 text-xs font-semibold text-exito">
                                                            <x-icono nombre="check" class="size-3.5" />
                                                            {{ $esc['decision'] }}
                                                        </span>
                                                    @else
                                                        <span class="inline-flex items-center gap-1 rounded-full bg-peligro-100 px-2.5 py-1 text-xs font-semibold text-peligro">
                                                            <x-icono nombre="alerta" class="size-3.5" />
                                                            {{ $esc['decision'] }}
                                                        </span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            <div id="sens-resumen-{{ $alt->id }}"
                                 @class([
                                     'mt-4 rounded-marca-sm border px-4 py-3.5 text-sm',
                                     'border-exito/25 bg-exito-100/60 text-azul' => $sens['es_robusta'] && $sens['base_viable'],
                                     'border-linea bg-neutro text-azul' => $sens['es_robusta'] && ! $sens['base_viable'],
                                     'border-aviso/30 bg-aviso-100 text-azul' => ! $sens['es_robusta'],
                                 ])>
                                <p class="font-semibold text-azul" id="sens-resumen-var-{{ $alt->id }}">
                                    Variable más crítica: <span class="text-aqua-600">{{ $sens['variable_critica'] }}</span> — {{ $sens['resumen_variable'] }}
                                </p>
                                <p class="mt-1 text-tinta-suave" id="sens-resumen-dec-{{ $alt->id }}">
                                    {{ $sens['resumen_decision'] }}
                                </p>
                            </div>
                        </section>

                        {{-- Diagrama de Flujo Neto de Efectivo Después de Impuestos (FNE) --}}
                        <div class="min-w-0">
                            <h3 class="text-base font-semibold text-azul">Diagrama de flujo neto de efectivo después de impuestos (FNE)</h3>
                            <p class="mt-0.5 text-sm text-tinta-suave">Flujos exactos (FNE_t) descontados para obtener el VPN (FEDI) y BAUE.</p>
                            <div
                                id="timeline-container-{{ $alt->id }}"
                                class="mt-4 grid auto-cols-[minmax(8rem,1fr)] grid-flow-col overflow-x-auto overscroll-x-contain pb-3"
                            >
                                @foreach ($res['flujo_caja'] as $flujo)
                                    <div class="text-center">
                                        @if ($flujo['monto'] < 0)
                                            <span class="inline-flex items-center gap-1 text-sm font-medium text-peligro">
                                                <x-icono nombre="flecha-abajo" class="size-4" />
                                                Salida
                                            </span>
                                            <div class="mt-0.5 text-[15px] font-semibold whitespace-nowrap text-peligro tabular-nums">
                                                -${{ number_format(abs($flujo['monto']), 2, '.', '') }}
                                            </div>
                                        @elseif ($flujo['monto'] > 0)
                                            <span class="inline-flex items-center gap-1 text-sm font-medium text-exito">
                                                <x-icono nombre="flecha-arriba" class="size-4" />
                                                Entrada
                                            </span>
                                            <div class="mt-0.5 text-[15px] font-semibold whitespace-nowrap text-exito tabular-nums">
                                                +${{ number_format($flujo['monto'], 2, '.', '') }}
                                            </div>
                                        @else
                                            <span class="inline-flex items-center gap-1 text-sm font-medium text-tinta-suave">
                                                Neutro
                                            </span>
                                            <div class="mt-0.5 text-[15px] font-semibold whitespace-nowrap text-tinta-suave tabular-nums">$0.00</div>
                                        @endif

                                        <div class="relative py-3">
                                            <span aria-hidden="true" class="absolute inset-x-0 top-1/2 h-px bg-azul/25 {{ $loop->first ? 'left-1/2' : '' }} {{ $loop->last ? 'right-1/2' : '' }}"></span>
                                            <span class="relative inline-flex size-8 items-center justify-center rounded-full bg-azul text-sm font-semibold text-blanco tabular-nums">
                                                {{ $flujo['anio'] }}
                                            </span>
                                        </div>

                                        <small class="block text-sm text-tinta-suave">
                                            @if ($flujo['anio'] === 0)
                                                Inversión inicial
                                            @elseif ($flujo['anio'] === $alt->vida_util_anios)
                                                FNE + rescate
                                            @else
                                                FNE anual
                                            @endif
                                        </small>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        {{-- Módulo de Verificación Cruzada / Memoria de Cálculo Paso a Paso --}}
                        <details id="memoria-{{ $alt->id }}" class="group rounded-marca border border-linea bg-neutro/40">
                            <summary class="flex cursor-pointer list-none flex-wrap items-center justify-between gap-4 px-5 py-4 font-semibold text-azul select-none hover:bg-neutro/80 sm:px-6">
                                <div>
                                    <span class="block text-base">Verificación cruzada y memoria de cálculo paso a paso</span>
                                    <span class="mt-0.5 block text-xs font-normal text-tinta-suave">
                                        Factores de equivalencia a 6 decimales, tabla proforma completa de FNE e impresión/exportación para el informe.
                                    </span>
                                </div>
                                <span class="inline-flex items-center gap-1.5 rounded-marca-sm border border-azul/20 bg-blanco px-3 py-1.5 text-xs font-medium text-azul">
                                    Desplegar memoria
                                </span>
                            </summary>

                            <div class="space-y-6 border-t border-linea bg-blanco p-5 sm:p-6">
                                <div class="flex flex-wrap items-center justify-between gap-3">
                                    <p class="text-sm text-tinta-suave">
                                        Contrasta celda por celda estos resultados con tu memoria de cálculo manual.
                                    </p>
                                    <div class="flex flex-wrap items-center gap-2.5">
                                        <button type="button"
                                                data-id="{{ $alt->id }}"
                                                class="btn-export-csv btn btn-secundario btn-chico">
                                            <x-icono nombre="archivo" class="size-4" />
                                            Exportar CSV (Excel)
                                        </button>
                                        <button type="button"
                                                data-id="{{ $alt->id }}"
                                                class="btn-print-memoria btn btn-primario btn-chico">
                                            <x-icono nombre="externo" class="size-4" />
                                            Imprimir / Guardar PDF
                                        </button>
                                    </div>
                                </div>

                                {{-- 1. Factores de Equivalencia Financiera (6 decimales) --}}
                                <div>
                                    <h4 class="text-sm font-semibold text-azul">
                                        1. Factores de equivalencia financiera (i = {{ number_format((float) $alt->tasa_tmar, 2, '.', '') }}%, n = <span id="fac-n-{{ $alt->id }}">{{ $alt->vida_util_anios }}</span> años)
                                    </h4>
                                    <dl class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-4">
                                        <div class="rounded-marca-sm border border-linea bg-neutro/50 px-4 py-3">
                                            <dt class="text-xs text-tinta-suave">(A/P, i, n) Recup. capital</dt>
                                            <dd id="fac-ap-{{ $alt->id }}" class="mt-1 text-base font-semibold text-azul tabular-nums">{{ number_format($factores['ap'], 6, '.', '') }}</dd>
                                        </div>
                                        <div class="rounded-marca-sm border border-linea bg-neutro/50 px-4 py-3">
                                            <dt class="text-xs text-tinta-suave">(A/F, i, n) Fondo amort.</dt>
                                            <dd id="fac-af-{{ $alt->id }}" class="mt-1 text-base font-semibold text-azul tabular-nums">{{ number_format($factores['af'], 6, '.', '') }}</dd>
                                        </div>
                                        <div class="rounded-marca-sm border border-linea bg-neutro/50 px-4 py-3">
                                            <dt class="text-xs text-tinta-suave">(P/A, i, n) VP serie unif.</dt>
                                            <dd id="fac-pa-{{ $alt->id }}" class="mt-1 text-base font-semibold text-azul tabular-nums">{{ number_format($factores['pa'], 6, '.', '') }}</dd>
                                        </div>
                                        <div class="rounded-marca-sm border border-linea bg-neutro/50 px-4 py-3">
                                            <dt class="text-xs text-tinta-suave">(P/F, i, n) VP pago único</dt>
                                            <dd id="fac-pfn-{{ $alt->id }}" class="mt-1 text-base font-semibold text-azul tabular-nums">{{ number_format($factores['pf_n'], 6, '.', '') }}</dd>
                                        </div>
                                    </dl>
                                    <p id="formula-sustituida-{{ $alt->id }}" class="mt-3 rounded-marca-sm bg-neutro px-4 py-2.5 text-xs text-tinta-suave tabular-nums">
                                        @if ($res['es_flujos_netos'])
                                            Ecuación (9.4) Modo Flujos Netos: BAUE = VPN × (A/P, i, n) = ${{ number_format((float) $res['vpn'], 2, '.', '') }} × {{ number_format($factores['ap'], 6, '.', '') }} = ${{ number_format((float) $res['caue'], 2, '.', '') }}
                                        @else
                                            Ecuación (9.4) Modo Solo Costos: CAUE = I_0(A/P, i, n) + Σ[C_t(P/F, i, t)(A/P, i, n)] - VS(A/F, i, n) = ${{ number_format((float) $res['caue'], 2, '.', '') }}
                                        @endif
                                    </p>
                                </div>

                                {{-- 2. Tabla Proforma de Flujo Neto de Efectivo (Año 0 a n) --}}
                                <div>
                                    <h4 class="text-sm font-semibold text-azul">
                                        2. Estado de resultados proforma y flujo neto de efectivo después de impuestos (FNE)
                                    </h4>
                                    <div class="mt-3 overflow-x-auto rounded-marca border border-linea">
                                        <table class="w-full min-w-[64rem] border-collapse text-right text-xs tabular-nums">
                                            <thead class="border-b border-linea bg-neutro text-tinta-suave">
                                                <tr>
                                                    <th scope="col" class="px-3 py-2.5 text-left font-medium">Año</th>
                                                    <th scope="col" class="px-3 py-2.5 font-medium">Ingresos</th>
                                                    <th scope="col" class="px-3 py-2.5 font-medium">(-) Costos</th>
                                                    <th scope="col" class="px-3 py-2.5 font-medium">(-) Deprec.</th>
                                                    <th scope="col" class="px-3 py-2.5 font-medium">= UAI</th>
                                                    <th scope="col" class="px-3 py-2.5 font-medium">(-) ISR ({{ number_format($tasaIsr, 0) }}%)</th>
                                                    <th scope="col" class="px-3 py-2.5 font-medium">= Util. Neta</th>
                                                    <th scope="col" class="px-3 py-2.5 font-medium">(+) Deprec.</th>
                                                    <th scope="col" class="px-3 py-2.5 font-medium">Inv. / VS</th>
                                                    <th scope="col" class="px-3 py-2.5 font-semibold text-azul">= FNE</th>
                                                    <th scope="col" class="px-3 py-2.5 font-medium">(P/F, i, t)</th>
                                                    <th scope="col" class="px-3 py-2.5 font-semibold text-azul">VP Descontado</th>
                                                </tr>
                                            </thead>
                                            <tbody id="proforma-tbody-{{ $alt->id }}" class="divide-y divide-linea bg-blanco">
                                                @foreach ($proforma['filas'] as $pf)
                                                    <tr>
                                                        <th scope="row" class="px-3 py-2 text-left font-semibold text-azul">{{ $pf['anio'] }}</th>
                                                        <td class="px-3 py-2">${{ number_format($pf['ingreso'], 2, '.', '') }}</td>
                                                        <td class="px-3 py-2">${{ number_format($pf['costo'], 2, '.', '') }}</td>
                                                        <td class="px-3 py-2">${{ number_format($pf['depreciacion'], 2, '.', '') }}</td>
                                                        <td class="px-3 py-2">${{ number_format($pf['uai'], 2, '.', '') }}</td>
                                                        <td class="px-3 py-2">${{ number_format($pf['isr'], 2, '.', '') }}</td>
                                                        <td class="px-3 py-2">${{ number_format($pf['utilidad_neta'], 2, '.', '') }}</td>
                                                        <td class="px-3 py-2">${{ number_format($pf['depreciacion'], 2, '.', '') }}</td>
                                                        <td class="px-3 py-2">${{ number_format($pf['inversion_salvamento'], 2, '.', '') }}</td>
                                                        <td class="px-3 py-2 font-semibold {{ $pf['fne'] < 0 ? 'text-peligro' : 'text-exito' }}">
                                                            ${{ number_format($pf['fne'], 2, '.', '') }}
                                                        </td>
                                                        <td class="px-3 py-2 text-tinta-suave">{{ number_format($pf['factor_pf'], 6, '.', '') }}</td>
                                                        <td class="px-3 py-2 font-semibold text-azul">${{ number_format($pf['vp'], 2, '.', '') }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                            <tfoot class="border-t border-linea bg-neutro/70 font-semibold text-azul">
                                                <tr>
                                                    <td colspan="11" class="px-3 py-2.5 text-right">Suma de Flujos Descontados = VPN (VAN):</td>
                                                    <td id="proforma-vpn-{{ $alt->id }}" class="px-3 py-2.5 text-right tabular-nums">
                                                        ${{ number_format($proforma['vpn'], 2, '.', '') }}
                                                    </td>
                                                </tr>
                                            </tfoot>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </details>

                        {{-- Plan de Depreciación Completo (LR + SDA dinámico) y Evidencias --}}
                        <div class="grid gap-10 border-t border-linea pt-10 lg:grid-cols-12">

                            <div class="min-w-0 lg:col-span-8">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <h3 class="text-base font-semibold text-azul">
                                        Plan de depreciación: línea recta y suma de dígitos
                                    </h3>
                                    <span id="dep-metodo-badge-{{ $alt->id }}"
                                          class="inline-flex rounded-full bg-aqua-100 px-2.5 py-0.5 text-xs font-medium text-azul">
                                        Escudo fiscal activo: Línea recta (LR)
                                    </span>
                                </div>

                                <div id="dep-table-wrap-{{ $alt->id }}" class="{{ count($res['depreciacion']) > 0 ? 'mt-4' : 'mt-4 hidden' }} overflow-x-auto rounded-marca border border-linea">
                                    <table class="w-full min-w-[44rem] border-collapse text-right text-sm tabular-nums">
                                        <thead class="border-b border-linea bg-neutro text-xs text-tinta-suave">
                                            <tr>
                                                <th scope="col" class="px-4 py-3 text-left font-medium">Año</th>
                                                <th scope="col" class="px-4 py-3 font-medium">Cuota LR</th>
                                                <th scope="col" class="px-4 py-3 font-medium">Acum. LR</th>
                                                <th scope="col" class="px-4 py-3 font-medium">Saldo LR</th>
                                                <th scope="col" class="px-4 py-3 font-medium">Cuota SDA</th>
                                                <th scope="col" class="px-4 py-3 font-medium">Acum. SDA</th>
                                                <th scope="col" class="px-4 py-3 font-medium">Saldo SDA</th>
                                            </tr>
                                        </thead>
                                        <tbody id="dep-tbody-{{ $alt->id }}" class="divide-y divide-linea bg-blanco">
                                            @foreach ($res['depreciacion'] as $fila)
                                                @php
                                                    $sdaFila = $res['depreciacion_sda_por_anio']->get($fila['anio']);
                                                @endphp
                                                <tr>
                                                    <th scope="row" class="px-4 py-2.5 text-left font-medium text-azul">{{ $fila['anio'] }}</th>
                                                    <td class="px-4 py-2.5">${{ number_format($fila['cuota'], 2, '.', '') }}</td>
                                                    <td class="px-4 py-2.5 text-tinta-suave">${{ number_format($fila['acumulada'], 2, '.', '') }}</td>
                                                    <td class="px-4 py-2.5">${{ number_format($fila['saldo'], 2, '.', '') }}</td>
                                                    <td class="px-4 py-2.5">${{ $sdaFila ? number_format($sdaFila['cuota'], 2, '.', '') : '0.00' }}</td>
                                                    <td class="px-4 py-2.5 text-tinta-suave">${{ $sdaFila ? number_format($sdaFila['acumulada'], 2, '.', '') : '0.00' }}</td>
                                                    <td class="px-4 py-2.5">${{ $sdaFila ? number_format($sdaFila['saldo'], 2, '.', '') : '0.00' }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>

                                <p id="dep-empty-{{ $alt->id }}" class="{{ count($res['depreciacion']) > 0 ? 'hidden' : 'mt-3' }} text-[15px] text-tinta-suave">
                                    Sin inversión depreciable para esta alternativa.
                                </p>
                            </div>

                            <div class="min-w-0 lg:col-span-4">
                                <h3 class="text-base font-semibold text-azul">Trazabilidad y evidencias</h3>
                                <ul class="mt-4 space-y-3 text-[15px]">
                                    @forelse ($res['evidencias'] as $ev)
                                        <li class="flex items-start gap-2.5">
                                            <x-icono nombre="archivo" class="mt-0.5 size-4 text-tinta-suave" />
                                            <a href="{{ $ev->archivo_url }}" target="_blank" rel="noopener"
                                               class="min-w-0 font-medium break-words text-azul underline decoration-aqua decoration-1 underline-offset-4 hover:decoration-2">
                                                {{ $ev->tipo }}: {{ $ev->descripcion }}
                                            </a>
                                        </li>
                                    @empty
                                        <li class="text-tinta-suave">Sin archivos adjuntos aún.</li>
                                    @endforelse
                                </ul>

                                <button
                                    type="button"
                                    data-modal-open="modalDetalle-{{ $alt->id }}"
                                    class="btn btn-secundario mt-6 w-full justify-between whitespace-normal text-left"
                                >
                                    Desglosar justificación, proveedores y evidencias
                                    <x-icono nombre="flecha-der" class="size-5" />
                                </button>
                            </div>
                        </div>
                    </div>
                </article>

                <dialog
                    id="modalDetalle-{{ $alt->id }}"
                    aria-labelledby="titulo-modal-{{ $alt->id }}"
                    class="m-auto max-h-[90dvh] w-[min(92vw,52rem)] rounded-marca-lg bg-blanco p-0 text-azul shadow-2xl backdrop:bg-azul-900/60"
                >
                    <div class="flex max-h-[90dvh] flex-col">
                        <div class="flex items-start justify-between gap-4 border-b border-linea px-6 py-5">
                            <h3 id="titulo-modal-{{ $alt->id }}" class="text-xl font-semibold text-azul">
                                Ficha técnica y auditoría: {{ $alt->nombre }}
                            </h3>
                            <button
                                type="button"
                                data-modal-close="modalDetalle-{{ $alt->id }}"
                                aria-label="Cerrar"
                                class="btn-icono -mt-1 -mr-2 hover:bg-azul-100/60 hover:text-azul"
                            >
                                <x-icono nombre="cerrar" class="size-5" />
                            </button>
                        </div>

                        <div class="space-y-8 overflow-y-auto px-6 py-6 text-[15px]">
                            <section>
                                <h4 class="font-semibold text-azul">Parámetros oficiales registrados</h4>
                                <dl class="mt-3 grid grid-cols-2 gap-x-6 gap-y-4 sm:grid-cols-3">
                                    <div><dt class="text-sm text-tinta-suave">Inversión inicial</dt><dd class="font-medium tabular-nums">${{ number_format((float) $alt->inversion_inicial, 2, '.', '') }}</dd></div>
                                    <div><dt class="text-sm text-tinta-suave">Ingreso o ahorro anual</dt><dd class="font-medium tabular-nums">${{ number_format((float) $alt->ingreso_anual, 2, '.', '') }}</dd></div>
                                    <div><dt class="text-sm text-tinta-suave">Costo operativo anual</dt><dd class="font-medium tabular-nums">${{ number_format((float) $alt->costo_operativo_anual, 2, '.', '') }}</dd></div>
                                    <div><dt class="text-sm text-tinta-suave">Valor de salvamento</dt><dd class="font-medium tabular-nums">${{ number_format((float) $alt->valor_salvamento, 2, '.', '') }}</dd></div>
                                    <div><dt class="text-sm text-tinta-suave">Vida útil</dt><dd class="font-medium tabular-nums">{{ $alt->vida_util_anios }} años</dd></div>
                                    <div><dt class="text-sm text-tinta-suave">TMAR aplicada</dt><dd class="font-medium tabular-nums">{{ number_format((float) $alt->tasa_tmar, 2, '.', '') }}%</dd></div>
                                    <div><dt class="text-sm text-tinta-suave">Sensibilidad base</dt><dd class="font-medium tabular-nums">±{{ $porcentajeSensInicial }}%</dd></div>
                                </dl>

                                <div class="mt-5 overflow-x-auto rounded-marca border border-linea">
                                    <table class="w-full border-collapse text-left text-sm">
                                        <thead class="border-b border-linea bg-neutro text-tinta-suave">
                                            <tr>
                                                <th scope="col" class="px-4 py-2 font-medium">Año</th>
                                                <th scope="col" class="px-4 py-2 text-right font-medium">Var. ingreso</th>
                                                <th scope="col" class="px-4 py-2 text-right font-medium">Var. costo</th>
                                                <th scope="col" class="px-4 py-2 text-right font-medium">FNE oficial</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-linea">
                                            @for ($anio = 1; $anio <= $alt->vida_util_anios; $anio++)
                                                @php
                                                    $vOf = $res['varianzas'][$anio] ?? ['varianza_ingreso_pct' => 0.0, 'varianza_costo_pct' => 0.0];
                                                    $fOf = $flujosPorAnio->get($anio) ?? ['monto' => 0.0];
                                                @endphp
                                                <tr>
                                                    <td class="px-4 py-2 font-medium text-azul">Año {{ $anio }}</td>
                                                    <td class="px-4 py-2 text-right tabular-nums">{{ number_format((float) $vOf['varianza_ingreso_pct'], 2, '.', '') }}%</td>
                                                    <td class="px-4 py-2 text-right tabular-nums">{{ number_format((float) $vOf['varianza_costo_pct'], 2, '.', '') }}%</td>
                                                    <td class="px-4 py-2 text-right font-medium tabular-nums">${{ number_format((float) $fOf['monto'], 2, '.', '') }}</td>
                                                </tr>
                                            @endfor
                                        </tbody>
                                    </table>
                                </div>
                            </section>

                            <section class="space-y-4 border-t border-linea pt-6">
                                <h4 class="font-semibold text-azul">Justificación operativa y proveedores</h4>

                                <div>
                                    <p class="font-medium text-azul">¿Por qué se evaluó esta alternativa?</p>
                                    <p class="mt-1 whitespace-pre-line text-tinta-suave">{{ $alt->justificacion_seleccion ?: 'Sin descripción registrada en el Panel Admin.' }}</p>
                                </div>

                                <div>
                                    <p class="font-medium text-azul">Dónde se cotizó o compró el activo (inversión inicial)</p>
                                    <p class="mt-1 whitespace-pre-line text-tinta-suave">{{ $alt->detalle_inversion ?: 'No aplica o sin detalle registrado en el Panel Admin.' }}</p>
                                </div>

                                <div>
                                    <p class="font-medium text-azul">Desglose de costos operativos, mantenimiento y seguro</p>
                                    <p class="mt-1 whitespace-pre-line text-tinta-suave">{{ $alt->detalle_costos_operativos ?: 'Sin detalle operativo registrado en el Panel Admin.' }}</p>
                                </div>

                                <div class="overflow-x-auto rounded-marca border border-linea">
                                    <table class="w-full border-collapse text-left text-sm">
                                        <thead class="border-b border-linea bg-neutro text-tinta-suave">
                                            <tr>
                                                <th scope="col" class="px-4 py-2.5 font-medium">Concepto</th>
                                                <th scope="col" class="px-4 py-2.5 text-right font-medium">Monto anual</th>
                                                <th scope="col" class="px-4 py-2.5 font-medium">Fuente</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-linea">
                                            @forelse ($alt->costos as $c)
                                                <tr class="align-top">
                                                    <td class="px-4 py-2.5">{{ $c->concepto }}</td>
                                                    <td class="px-4 py-2.5 text-right tabular-nums">${{ number_format((float) $c->monto_anual, 2, '.', '') }}</td>
                                                    <td class="px-4 py-2.5">
                                                        @if ($c->fuenteEvidencia)
                                                            <a href="{{ $c->fuenteEvidencia->archivo_url }}" target="_blank" rel="noopener"
                                                               class="text-azul underline decoration-aqua underline-offset-4 hover:decoration-2">
                                                                {{ $c->fuenteEvidencia->descripcion }}
                                                            </a>
                                                        @endif
                                                        @if ($c->fuente_nota)
                                                            <span>{{ $c->fuente_nota }}</span>
                                                        @endif
                                                        @if (!$c->fuenteEvidencia && !$c->fuente_nota)
                                                            <span class="text-peligro">Sin fuente</span>
                                                        @endif

                                                        @if ($c->fuentes_completas)
                                                            <span class="mt-1 flex items-center gap-1 font-medium text-exito">
                                                                <x-icono nombre="check" class="size-4" />
                                                                {{ $c->num_fuentes }} de 2 fuentes
                                                            </span>
                                                        @else
                                                            <span class="mt-1 flex items-center gap-1 font-medium text-peligro">
                                                                <x-icono nombre="alerta" class="size-4" />
                                                                {{ $c->num_fuentes }} de 2 fuentes
                                                            </span>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="3" class="px-4 py-3 text-tinta-suave">
                                                        Sin costos desglosados en el Panel Admin.
                                                    </td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                        @if ($alt->costos->isNotEmpty())
                                            <tfoot class="border-t border-linea bg-neutro/60 font-semibold">
                                                <tr class="align-top">
                                                    <td class="px-4 py-2.5">Total desglosado</td>
                                                    <td class="px-4 py-2.5 text-right tabular-nums">
                                                        ${{ number_format($alt->total_costos_detallados, 2, '.', '') }}
                                                    </td>
                                                    <td class="px-4 py-2.5">
                                                        @if ($alt->costos_cuadran)
                                                            <span class="flex items-center gap-1 text-exito">
                                                                <x-icono nombre="check" class="size-4" />
                                                                Coincide con el costo operativo anual
                                                            </span>
                                                        @else
                                                            <span class="flex items-start gap-1 text-peligro">
                                                                <x-icono nombre="alerta" class="mt-0.5 size-4" />
                                                                No coincide con el costo operativo anual (${{ number_format((float) $alt->costo_operativo_anual, 2, '.', '') }})
                                                            </span>
                                                        @endif
                                                    </td>
                                                </tr>
                                            </tfoot>
                                        @endif
                                    </table>
                                </div>

                                <h5 class="pt-2 font-medium text-azul">Fuentes de los datos clave</h5>
                                <div class="overflow-x-auto rounded-marca border border-linea">
                                    <table class="w-full border-collapse text-left text-sm">
                                        <thead class="border-b border-linea bg-neutro text-tinta-suave">
                                            <tr>
                                                <th scope="col" class="px-4 py-2.5 font-medium">Dato</th>
                                                <th scope="col" class="px-4 py-2.5 font-medium">Valor</th>
                                                <th scope="col" class="px-4 py-2.5 font-medium">Fuentes</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-linea">
                                            @foreach ($alt->fuentes_por_dato as $d)
                                                <tr class="align-top">
                                                    <td class="px-4 py-2.5 font-medium">{{ $d['etiqueta'] }}</td>
                                                    <td class="px-4 py-2.5 tabular-nums">{{ $d['valor'] }}</td>
                                                    <td class="px-4 py-2.5">
                                                        @foreach ($d['fuentes'] as $f)
                                                            <div>
                                                                @if ($f->fuenteEvidencia)
                                                                    <a href="{{ $f->fuenteEvidencia->archivo_url }}" target="_blank" rel="noopener"
                                                                       class="text-azul underline decoration-aqua underline-offset-4 hover:decoration-2">
                                                                        {{ $f->fuenteEvidencia->descripcion }}
                                                                    </a>
                                                                @endif
                                                                @if ($f->fuente_nota)
                                                                    <span>{{ $f->fuente_nota }}</span>
                                                                @endif
                                                            </div>
                                                        @endforeach

                                                        @if ($d['completo'])
                                                            <span class="mt-1 flex items-center gap-1 font-medium text-exito">
                                                                <x-icono nombre="check" class="size-4" />
                                                                {{ $d['cantidad'] }} de 2 fuentes
                                                            </span>
                                                        @else
                                                            <span class="mt-1 flex items-center gap-1 font-medium text-peligro">
                                                                <x-icono nombre="alerta" class="size-4" />
                                                                {{ $d['cantidad'] }} de 2 fuentes
                                                            </span>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </section>

                            <section class="space-y-4 border-t border-linea pt-6">
                                <h4 class="font-semibold text-azul">Fuentes de verificación y evidencias documentales</h4>

                                <div>
                                    <p class="font-medium text-azul">Respaldo contable o entrevistas</p>
                                    <p class="mt-1 whitespace-pre-line text-tinta-suave">{{ $alt->fuentes_verificacion ?: 'Sin fuentes citadas aún.' }}</p>
                                </div>

                                <div class="divide-y divide-linea rounded-marca border border-linea">
                                    @forelse ($res['evidencias'] as $ev)
                                        <a href="{{ $ev->archivo_url }}" target="_blank" rel="noopener"
                                           class="flex items-center gap-4 px-4 py-3.5 transition-[background-color] duration-150 first:rounded-t-marca last:rounded-b-marca hover:bg-neutro/70">
                                            <x-icono nombre="archivo" class="size-5 text-tinta-suave" />
                                            <span class="min-w-0 flex-1">
                                                <strong class="block font-medium text-azul">{{ $ev->descripcion }}</strong>
                                                <span class="text-sm text-tinta-suave">{{ $ev->tipo }}</span>
                                            </span>
                                            <span class="inline-flex shrink-0 items-center gap-1.5 text-sm font-medium text-aqua-600">
                                                Abrir archivo
                                                <x-icono nombre="externo" class="size-4" />
                                            </span>
                                        </a>
                                    @empty
                                        <div class="aviso rounded-marca bg-aviso-100 text-aviso">
                                            <x-icono nombre="alerta" class="mt-0.5 size-5" />
                                            <p>Aún no se han subido archivos adjuntos (cotizaciones, facturas o entrevistas) para esta alternativa desde el Panel Admin.</p>
                                        </div>
                                    @endforelse
                                </div>
                            </section>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-linea bg-neutro/60 px-6 py-4">
                            @if (auth()->check() && auth()->user()->role->puedeVerEvaluacion())
                                <a href="{{ route('admin.alternativas.edit', $alt) }}" class="btn btn-secundario btn-chico">
                                    <x-icono nombre="lapiz" class="size-4" />
                                    Editar alternativa
                                </a>
                            @endif
                            <button
                                type="button"
                                data-modal-close="modalDetalle-{{ $alt->id }}"
                                class="btn btn-primario btn-chico px-4"
                            >
                                Cerrar
                            </button>
                        </div>
                    </div>
                </dialog>
            @empty
                <div class="col-span-full rounded-marca-lg border border-dashed border-azul/30 p-10 text-center">
                    <p class="text-[15px] text-tinta-suave">Aún no hay alternativas registradas. Agrégalas desde el panel de administración.</p>
                </div>
            @endforelse
        </div>
    </div>

    <script src="{{ asset('js/dashboard.js') }}" defer></script>
@endsection