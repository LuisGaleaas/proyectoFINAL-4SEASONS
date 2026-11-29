@extends('layouts.app')

@section('title', '4Seasons | Reemplazo y vida económica del activo')

@section('content')
    @php
        $alternativasJson = $alternativas->mapWithKeys(fn ($a) => [
            $a->id => [
                'id' => $a->id,
                'nombre' => $a->nombre,
                'p' => number_format((float) $a->inversion_inicial, 2, '.', ''),
                'vs' => number_format((float) $a->valor_salvamento, 2, '.', ''),
                'n' => max(1, (int) $a->vida_util_anios),
                'cao' => number_format((float) $a->costo_operativo_anual, 2, '.', ''),
                'ingresos' => number_format((float) $a->ingreso_anual, 2, '.', ''),
                'tmar' => number_format((float) $a->tasa_tmar, 2, '.', ''),
            ],
        ])->all();

        $tmarVista = number_format((float) $comparacion_inicial['tasa_tmar'], 2, '.', '');
        $filaOptimaInicial = collect($vida_economica_inicial['filas'])->firstWhere('es_optimo', true);
    @endphp

    <div class="mx-auto max-w-6xl px-4 pt-6 pb-24 sm:px-6 lg:px-8"
         id="reemplazo-root"
         data-alternativas='@json($alternativasJson)'>

        {{-- Encabezado --}}
        <div class="flex flex-wrap items-end justify-between gap-x-8 gap-y-5 border-b border-linea pb-8">
            <div class="min-w-0 max-w-3xl">
                <h1 class="text-3xl leading-tight font-semibold tracking-[-0.02em] text-azul sm:text-4xl">
                    Análisis de retiro, reemplazo y vida económica
                </h1>
                <p class="mt-2 text-[15px] text-tinta-suave">
                    Evaluación Defensor vs. Retador (convención Valor Anual VAD / VAR) y determinación del año óptimo de retiro (k*) por costo mínimo equivalente.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('dashboard') }}" class="btn btn-fantasma">
                    <x-icono nombre="flecha-izq" class="size-4" />
                    Tablero de evaluación
                </a>
                <a href="{{ url('/admin') }}" class="btn btn-secundario">
                    Panel admin
                    <x-icono nombre="flecha-der" class="size-4" />
                </a>
            </div>
        </div>

        {{-- ===================================================================== --}}
        {{-- PANEL 1: COMPARADOR DEFENSOR VS. RETADOR (CONVENCIÓN VAD VS. VAR)     --}}
        {{-- ===================================================================== --}}
        <section aria-labelledby="titulo-panel-reemplazo" class="mt-10 space-y-6">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div class="max-w-2xl">
                    <h2 id="titulo-panel-reemplazo" class="text-2xl font-semibold text-azul">
                        1. Comparador Defensor vs. Retador (VAD vs. VAR)
                    </h2>
                    <p class="mt-1 text-sm text-tinta-suave">
                        Compara mantener el status quo o activo en uso (Defensor) frente a incorporar la alternativa propuesta (Retador). Signo negativo indica desembolso neto anual; signo positivo indica beneficio neto anual.
                    </p>
                </div>

                <div class="w-full sm:w-52">
                    <label for="reemp-tmar" class="etiqueta text-sm">TMAR de evaluación</label>
                    <div class="campo-unidad">
                        <input type="number"
                               id="reemp-tmar"
                               min="0"
                               max="100"
                               step="0.01"
                               value="{{ $tmarVista }}"
                               class="reemp-input campo campo-compacto font-semibold tabular-nums" />
                        <span>%</span>
                    </div>
                </div>
            </div>

            {{-- Dictamen técnico automático --}}
            <div id="reemp-dictamen-box"
                 role="status"
                 class="rounded-marca-lg bg-azul px-6 py-6 text-blanco sm:px-8">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <span id="reemp-badge-accion"
                          class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold {{ $comparacion_inicial['reemplazar'] ? 'bg-aqua text-azul-900' : 'bg-blanco/15 text-blanco' }}">
                        {{ $comparacion_inicial['accion'] }}
                    </span>
                    <span class="text-xs text-azul-100 tabular-nums">
                        Regla: Si VAR &gt; VAD → Reemplazar ahora | Si VAD ≥ VAR → Conservar Defensor
                    </span>
                </div>
                <p id="reemp-dictamen-texto" class="mt-3 text-xl leading-snug font-semibold text-aqua sm:text-2xl">
                    {{ $comparacion_inicial['dictamen'] }}
                </p>
            </div>

            {{-- Tarjetas de indicadores VAD, VAR, Diferencia y Factores --}}
            <dl class="grid grid-cols-1 gap-px overflow-hidden rounded-marca border border-linea bg-linea sm:grid-cols-3">
                <div class="bg-blanco px-5 py-5">
                    <dt class="text-sm text-tinta-suave">Valor Anual Defensor (VAD)</dt>
                    <dd id="reemp-vad-val"
                        class="mt-1 text-2xl font-semibold tabular-nums sm:text-3xl {{ $comparacion_inicial['vad'] < 0 ? 'text-peligro' : 'text-exito' }}">
                        {{ $comparacion_inicial['vad'] < 0 ? '-$' . number_format(abs($comparacion_inicial['vad']), 2, '.', '') : '+$' . number_format($comparacion_inicial['vad'], 2, '.', '') }}
                    </dd>
                    <p id="reemp-fac-def" class="mt-2 text-xs text-tinta-suave tabular-nums">
                        (A/P, i, {{ $comparacion_inicial['factores_defensor']['n'] }}) = {{ number_format($comparacion_inicial['factores_defensor']['ap'], 6, '.', '') }} ·
                        (A/F) = {{ number_format($comparacion_inicial['factores_defensor']['af'], 6, '.', '') }}
                    </p>
                </div>

                <div class="bg-blanco px-5 py-5">
                    <dt class="text-sm text-tinta-suave">Valor Anual Retador (VAR)</dt>
                    <dd id="reemp-var-val"
                        class="mt-1 text-2xl font-semibold tabular-nums sm:text-3xl {{ $comparacion_inicial['var'] < 0 ? 'text-peligro' : 'text-exito' }}">
                        {{ $comparacion_inicial['var'] < 0 ? '-$' . number_format(abs($comparacion_inicial['var']), 2, '.', '') : '+$' . number_format($comparacion_inicial['var'], 2, '.', '') }}
                    </dd>
                    <p id="reemp-fac-ret" class="mt-2 text-xs text-tinta-suave tabular-nums">
                        (A/P, i, {{ $comparacion_inicial['factores_retador']['n'] }}) = {{ number_format($comparacion_inicial['factores_retador']['ap'], 6, '.', '') }} ·
                        (A/F) = {{ number_format($comparacion_inicial['factores_retador']['af'], 6, '.', '') }}
                    </p>
                </div>

                <div class="bg-blanco px-5 py-5">
                    <dt class="text-sm text-tinta-suave">Ventaja económica anual neta</dt>
                    <dd id="reemp-dif-val" class="mt-1 text-2xl font-semibold text-aqua-600 tabular-nums sm:text-3xl">
                        ${{ number_format($comparacion_inicial['diferencia_anual'], 2, '.', '') }} / año
                    </dd>
                    <p id="reemp-dif-sub" class="mt-2 text-xs text-tinta-suave">
                        {{ $comparacion_inicial['reemplazar'] ? 'Ahorro o beneficio adicional a favor del Retador' : 'Ahorro o ventaja anual a favor del Defensor' }}
                    </p>
                </div>
            </dl>

            {{-- Formularios lado a lado: Defensor vs Retador --}}
            <div class="grid gap-6 lg:grid-cols-2">
                {{-- Tarjeta Defensor --}}
                <fieldset class="rounded-marca-lg border border-linea bg-blanco p-6">
                    <legend class="float-left w-full text-lg font-semibold text-azul">
                        Defensor (situación actual / activo en uso)
                    </legend>
                    <p class="clear-left pt-1 text-xs text-tinta-suave">
                        VAD = -P_def(A/P, i, n) + VS_def(A/F, i, n) - CAO_def + Ingresos_def
                    </p>

                    <div class="mt-5 space-y-4">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="def-modo" class="etiqueta text-sm">Modalidad del Defensor</label>
                                <select id="def-modo" class="campo campo-compacto">
                                    <option value="DIRECTO" @selected(($defensor_inicial['p'] ?? 0) <= 0)>Gasto directo / Tercerización (P = $0)</option>
                                    <option value="ACTIVO" @selected(($defensor_inicial['p'] ?? 0) > 0)>Activo propio existente en uso</option>
                                </select>
                            </div>

                            <div>
                                <label for="def-cargar-alt" class="etiqueta text-sm">Precargar desde alternativa</label>
                                <select id="def-cargar-alt" class="campo campo-compacto">
                                    <option value="">Escenario manual / Status quo</option>
                                    @foreach ($alternativas as $altOpt)
                                        <option value="{{ $altOpt->id }}">{{ $altOpt->nombre }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div>
                            <label for="def-nombre" class="etiqueta text-sm">Nombre o descripción del Defensor</label>
                            <input type="text" id="def-nombre" value="{{ $defensor_inicial['nombre'] }}" class="reemp-input campo campo-compacto" />
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="def-p" class="etiqueta text-sm">Valor comercial actual (P_def)</label>
                                <div class="campo-unidad">
                                    <span>$</span>
                                    <input type="number" id="def-p" min="0" step="0.01"
                                           value="{{ number_format((float) $defensor_inicial['p'], 2, '.', '') }}"
                                           class="reemp-input campo campo-compacto tabular-nums" />
                                </div>
                            </div>

                            <div>
                                <label for="def-vs" class="etiqueta text-sm">Salvamento final (VS_def)</label>
                                <div class="campo-unidad">
                                    <span>$</span>
                                    <input type="number" id="def-vs" min="0" step="0.01"
                                           value="{{ number_format((float) $defensor_inicial['vs'], 2, '.', '') }}"
                                           class="reemp-input campo campo-compacto tabular-nums" />
                                </div>
                            </div>

                            <div>
                                <label for="def-n" class="etiqueta text-sm">Vida restante (n_def)</label>
                                <div class="campo-unidad">
                                    <input type="number" id="def-n" min="1" max="50"
                                           value="{{ $defensor_inicial['n'] }}"
                                           class="reemp-input campo campo-compacto tabular-nums" />
                                    <span>años</span>
                                </div>
                            </div>

                            <div>
                                <label for="def-cao" class="etiqueta text-sm">Costo anual (CAO_def)</label>
                                <div class="campo-unidad">
                                    <span>$</span>
                                    <input type="number" id="def-cao" min="0" step="0.01"
                                           value="{{ number_format((float) $defensor_inicial['cao'], 2, '.', '') }}"
                                           class="reemp-input campo campo-compacto tabular-nums" />
                                </div>
                            </div>

                            <div class="sm:col-span-2">
                                <label for="def-ing" class="etiqueta text-sm">Ingresos anuales asociados (opcional)</label>
                                <div class="campo-unidad">
                                    <span>$</span>
                                    <input type="number" id="def-ing" min="0" step="0.01"
                                           value="{{ number_format((float) $defensor_inicial['ingresos'], 2, '.', '') }}"
                                           class="reemp-input campo campo-compacto tabular-nums" />
                                </div>
                            </div>
                        </div>
                    </div>
                </fieldset>

                {{-- Tarjeta Retador --}}
                <fieldset class="rounded-marca-lg border-2 border-aqua/60 bg-blanco p-6">
                    <legend class="float-left w-full text-lg font-semibold text-azul">
                        Retador (nueva alternativa propuesta)
                    </legend>
                    <p class="clear-left pt-1 text-xs text-tinta-suave">
                        VAR = -I_ret(A/P, i, n) + VS_ret(A/F, i, n) - CAO_ret + Ingresos_ret
                    </p>

                    <div class="mt-5 space-y-4">
                        <div>
                            <label for="ret-cargar-alt" class="etiqueta text-sm">Cargar datos de alternativa registrada en 4Seasons</label>
                            <select id="ret-cargar-alt" class="campo campo-compacto">
                                <option value="">Edición personalizada</option>
                                @foreach ($alternativas as $altOpt)
                                    <option value="{{ $altOpt->id }}" @selected(($retador_inicial['alternativa_id'] ?? null) === $altOpt->id)>
                                        {{ $altOpt->nombre }} (I_0: ${{ number_format((float) $altOpt->inversion_inicial, 2) }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="ret-nombre" class="etiqueta text-sm">Nombre de la alternativa Retadora</label>
                            <input type="text" id="ret-nombre" value="{{ $retador_inicial['nombre'] }}" class="reemp-input campo campo-compacto" />
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="ret-p" class="etiqueta text-sm">Inversión inicial (I_ret)</label>
                                <div class="campo-unidad">
                                    <span>$</span>
                                    <input type="number" id="ret-p" min="0" step="0.01"
                                           value="{{ number_format((float) $retador_inicial['p'], 2, '.', '') }}"
                                           class="reemp-input campo campo-compacto tabular-nums" />
                                </div>
                            </div>

                            <div>
                                <label for="ret-vs" class="etiqueta text-sm">Valor salvamento (VS_ret)</label>
                                <div class="campo-unidad">
                                    <span>$</span>
                                    <input type="number" id="ret-vs" min="0" step="0.01"
                                           value="{{ number_format((float) $retador_inicial['vs'], 2, '.', '') }}"
                                           class="reemp-input campo campo-compacto tabular-nums" />
                                </div>
                            </div>

                            <div>
                                <label for="ret-n" class="etiqueta text-sm">Vida útil (n_ret)</label>
                                <div class="campo-unidad">
                                    <input type="number" id="ret-n" min="1" max="50"
                                           value="{{ $retador_inicial['n'] }}"
                                           class="reemp-input campo campo-compacto tabular-nums" />
                                    <span>años</span>
                                </div>
                            </div>

                            <div>
                                <label for="ret-cao" class="etiqueta text-sm">Costo operativo anual (CAO_ret)</label>
                                <div class="campo-unidad">
                                    <span>$</span>
                                    <input type="number" id="ret-cao" min="0" step="0.01"
                                           value="{{ number_format((float) $retador_inicial['cao'], 2, '.', '') }}"
                                           class="reemp-input campo campo-compacto tabular-nums" />
                                </div>
                            </div>

                            <div class="sm:col-span-2">
                                <label for="ret-ing" class="etiqueta text-sm">Ingresos o ahorros anuales asociados (opcional)</label>
                                <div class="campo-unidad">
                                    <span>$</span>
                                    <input type="number" id="ret-ing" min="0" step="0.01"
                                           value="{{ number_format((float) $retador_inicial['ingresos'], 2, '.', '') }}"
                                           class="reemp-input campo campo-compacto tabular-nums" />
                                </div>
                            </div>
                        </div>
                    </div>
                </fieldset>
            </div>
        </section>

        {{-- ===================================================================== --}}
        {{-- PANEL 2: CALCULADORA DE VIDA ECONÓMICA DEL ACTIVO (AÑO ÓPTIMO k*)     --}}
        {{-- ===================================================================== --}}
        <section aria-labelledby="titulo-panel-vida" class="mt-16 space-y-6 border-t border-linea pt-12">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div class="max-w-3xl">
                    <h2 id="titulo-panel-vida" class="text-2xl font-semibold text-azul">
                        2. Calculadora de vida económica óptima del activo (k*)
                    </h2>
                    <p class="mt-1 text-sm text-tinta-suave">
                        Determina el horizonte exacto de retiro <strong class="font-medium text-azul">k*</strong> que minimiza el Costo Anual Uniforme Equivalente total:
                        <code class="rounded bg-blanco px-1.5 py-0.5 text-xs font-semibold text-azul">CAUE_k = P_0(A/P, i, k) - VS_k(A/F, i, k) + [Σ CAO_t(P/F, i, t)](A/P, i, k)</code>.
                    </p>
                </div>

                <div class="w-full sm:w-64">
                    <label for="vida-cargar-alt" class="etiqueta text-sm">Precargar activo desde BD</label>
                    <select id="vida-cargar-alt" class="campo campo-compacto">
                        <option value="">Seleccionar alternativa...</option>
                        @foreach ($alternativas as $altOpt)
                            @if ((float) $altOpt->inversion_inicial > 0)
                                <option value="{{ $altOpt->id }}">{{ $altOpt->nombre }}</option>
                            @endif
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- Controles generadores de curva de deterioro --}}
            <fieldset class="rounded-marca-lg border border-linea bg-blanco p-5 sm:p-6">
                <legend class="float-left w-full text-base font-semibold text-azul">Parámetros del activo y proyección de deterioro</legend>
                <p class="clear-left pt-1 text-xs text-tinta-suave">
                    Ajusta los parámetros globales para proyectar la serie o edita manualmente año por año los valores de mercado (VS_k) y mantenimiento (CAO_k) en la tabla inferior.
                </p>

                <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-6">
                    <div>
                        <label for="vida-p0" class="etiqueta text-xs">Costo inicial (P_0)</label>
                        <div class="campo-unidad">
                            <span>$</span>
                            <input type="number" id="vida-p0" min="0" step="0.01"
                                   value="{{ number_format($vida_economica_inicial['costo_inicial'], 2, '.', '') }}"
                                   class="campo campo-compacto tabular-nums" />
                        </div>
                    </div>

                    <div>
                        <label for="vida-tmar" class="etiqueta text-xs">TMAR (i)</label>
                        <div class="campo-unidad">
                            <input type="number" id="vida-tmar" min="0" max="100" step="0.01"
                                   value="{{ number_format($vida_economica_inicial['tasa_tmar'], 2, '.', '') }}"
                                   class="campo campo-compacto tabular-nums" />
                            <span>%</span>
                        </div>
                    </div>

                    <div>
                        <label for="vida-horizonte" class="etiqueta text-xs">Horizonte máx. (N)</label>
                        <div class="campo-unidad">
                            <input type="number" id="vida-horizonte" min="2" max="25"
                                   value="{{ $horizonte_vida_inicial }}"
                                   class="campo campo-compacto tabular-nums" />
                            <span>años</span>
                        </div>
                    </div>

                    <div>
                        <label for="vida-cao-base" class="etiqueta text-xs">CAO Año 1</label>
                        <div class="campo-unidad">
                            <span>$</span>
                            <input type="number" id="vida-cao-base" min="0" step="0.01"
                                   value="{{ number_format((float) $cao_base_vida_inicial, 2, '.', '') }}"
                                   class="campo campo-compacto tabular-nums" />
                        </div>
                    </div>

                    <div>
                        <label for="vida-dep-mercado" class="etiqueta text-xs">Caída anual VS</label>
                        <div class="campo-unidad">
                            <input type="number" id="vida-dep-mercado" min="0" max="95" step="1"
                                   value="22"
                                   class="campo campo-compacto tabular-nums" />
                            <span>%</span>
                        </div>
                    </div>

                    <div class="flex items-end">
                        <button type="button" id="btn-proyectar-curva" class="btn btn-secundario btn-chico w-full">
                            Recalcular deterioro
                        </button>
                    </div>
                </div>
            </fieldset>

            {{-- Indicadores resultado de Vida Económica k* --}}
            <dl class="grid grid-cols-2 gap-px overflow-hidden rounded-marca border border-linea bg-linea lg:grid-cols-4">
                <div class="bg-azul px-5 py-5 text-blanco">
                    <dt class="text-sm text-azul-100">Vida económica óptima (k*)</dt>
                    <dd id="vida-optimo-anio" class="mt-1 text-2xl font-semibold text-aqua tabular-nums sm:text-3xl">
                        Año {{ $vida_economica_inicial['anio_optimo'] ?? '—' }}
                    </dd>
                </div>

                <div class="bg-blanco px-5 py-5">
                    <dt class="text-sm text-tinta-suave">CAUE mínimo en k*</dt>
                    <dd id="vida-optimo-caue" class="mt-1 text-2xl font-semibold text-azul tabular-nums sm:text-3xl">
                        ${{ number_format($vida_economica_inicial['caue_minimo'], 2, '.', '') }}
                    </dd>
                </div>

                <div class="bg-blanco px-5 py-5">
                    <dt class="text-sm text-tinta-suave">Recup. capital CR(k*)</dt>
                    <dd id="vida-optimo-cr" class="mt-1 text-2xl font-semibold text-azul tabular-nums sm:text-3xl">
                        ${{ number_format((float) ($filaOptimaInicial['recuperacion_capital'] ?? 0), 2, '.', '') }}
                    </dd>
                </div>

                <div class="bg-blanco px-5 py-5">
                    <dt class="text-sm text-tinta-suave">CAO equivalente (k*)</dt>
                    <dd id="vida-optimo-cao" class="mt-1 text-2xl font-semibold text-aqua-600 tabular-nums sm:text-3xl">
                        ${{ number_format((float) ($filaOptimaInicial['cao_equivalente'] ?? 0), 2, '.', '') }}
                    </dd>
                </div>
            </dl>

            {{-- Gráfica SVG interactiva de la curva de CAUE Total, CR(k) y CAO_eq(k) --}}
            <div class="rounded-marca-lg border border-linea bg-blanco p-5 sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h3 class="text-base font-semibold text-azul">Curva de costo anual uniforme equivalente (CAUE_k)</h3>
                        <p class="text-xs text-tinta-suave">Interacción entre la caída del costo de capital y el incremento del mantenimiento acumulado.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-4 text-xs font-medium text-tinta-suave">
                        <span class="inline-flex items-center gap-1.5">
                            <span class="inline-block h-2.5 w-2.5 rounded-full bg-azul"></span> CAUE Total (k)
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="inline-block h-0.5 w-4 bg-tinta-suave"></span> Recup. Capital CR(k)
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="inline-block h-0.5 w-4 bg-aqua-600"></span> CAO Equiv. (k)
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="inline-block h-3 w-3 rounded-full border-2 border-azul bg-aqua"></span> Óptimo k*
                        </span>
                    </div>
                </div>

                <div class="mt-4 overflow-x-auto">
                    <svg id="vida-svg-chart"
                         viewBox="0 0 760 270"
                         class="h-64 w-full min-w-[38rem]"
                         role="img"
                         aria-label="Gráfica de curvas de vida económica y punto mínimo CAUE"></svg>
                </div>
            </div>

            {{-- Tabla interactiva año por año k = 1..N --}}
            <div class="overflow-x-auto rounded-marca-lg border border-linea bg-blanco">
                <table class="w-full min-w-[54rem] border-collapse text-right text-sm tabular-nums">
                    <thead class="border-b border-linea bg-neutro text-xs text-tinta-suave">
                        <tr>
                            <th scope="col" class="px-4 py-3 text-left font-medium">Año (k)</th>
                            <th scope="col" class="w-44 px-3 py-3 font-medium">Valor mercado VS_k ($)</th>
                            <th scope="col" class="w-44 px-3 py-3 font-medium">Costo operación CAO_k ($)</th>
                            <th scope="col" class="px-4 py-3 font-medium">Recup. capital CR(k)</th>
                            <th scope="col" class="px-4 py-3 font-medium">CAO equiv. anual</th>
                            <th scope="col" class="px-4 py-3 pr-5 font-semibold text-azul">CAUE Total (k)</th>
                        </tr>
                    </thead>
                    <tbody id="vida-tbody" class="divide-y divide-linea">
                        @foreach ($vida_economica_inicial['filas'] as $fVida)
                            <tr data-anio="{{ $fVida['anio'] }}"
                                class="{{ $fVida['es_optimo'] ? 'bg-aqua-100/55 font-semibold' : '' }}">
                                <th scope="row" class="px-4 py-2.5 text-left font-semibold text-azul">
                                    <span>Año {{ $fVida['anio'] }}</span>
                                    <span class="vida-badge-optimo {{ $fVida['es_optimo'] ? 'ml-2 inline-flex' : 'hidden' }} items-center rounded-full bg-aqua px-2 py-0.5 text-[11px] font-semibold text-azul-900">
                                        Óptimo (k*)
                                    </span>
                                </th>
                                <td class="px-3 py-2">
                                    <div class="campo-unidad">
                                        <span>$</span>
                                        <input type="number" min="0" step="0.01"
                                               value="{{ number_format($fVida['vs'], 2, '.', '') }}"
                                               data-anio="{{ $fVida['anio'] }}"
                                               data-campo="vs"
                                               aria-label="Valor de salvamento en año {{ $fVida['anio'] }}"
                                               class="vida-fila-input campo campo-compacto text-right tabular-nums" />
                                    </div>
                                </td>
                                <td class="px-3 py-2">
                                    <div class="campo-unidad">
                                        <span>$</span>
                                        <input type="number" min="0" step="0.01"
                                               value="{{ number_format($fVida['cao'], 2, '.', '') }}"
                                               data-anio="{{ $fVida['anio'] }}"
                                               data-campo="cao"
                                               aria-label="Costo anual de operación en año {{ $fVida['anio'] }}"
                                               class="vida-fila-input campo campo-compacto text-right tabular-nums" />
                                    </div>
                                </td>
                                <td class="px-4 py-2.5 vida-cell-cr">${{ number_format($fVida['recuperacion_capital'], 2, '.', '') }}</td>
                                <td class="px-4 py-2.5 vida-cell-cao-eq">${{ number_format($fVida['cao_equivalente'], 2, '.', '') }}</td>
                                <td class="px-4 py-2.5 pr-5 font-semibold text-azul vida-cell-caue">${{ number_format($fVida['caue'], 2, '.', '') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <script>
        document.addEventListener("DOMContentLoaded", function () {
            const root = document.getElementById("reemplazo-root");
            const alternativasBD = JSON.parse(root?.getAttribute("data-alternativas") || "{}");

            function r2(val) {
                if (Math.abs(val) < 1e-9) return 0;
                return Math.round((val + Number.EPSILON) * 100) / 100;
            }

            function factoresEq(iPct, n) {
                const i = Math.max(0, iPct) / 100.0;
                const k = Math.max(1, n);
                if (i === 0) {
                    return { ap: 1.0 / k, af: 1.0 / k };
                }
                const pot = Math.pow(1.0 + i, k);
                const den = pot - 1.0;
                return {
                    ap: den > 0 ? (i * pot) / den : 0,
                    af: den > 0 ? i / den : 0,
                };
            }

            // =================================================================
            // PANEL 1: DEFENSOR VS. RETADOR
            // =================================================================
            const reempTmar = document.getElementById("reemp-tmar");
            const defModo = document.getElementById("def-modo");
            const defCargarAlt = document.getElementById("def-cargar-alt");
            const retCargarAlt = document.getElementById("ret-cargar-alt");

            const defInputs = {
                nombre: document.getElementById("def-nombre"),
                p: document.getElementById("def-p"),
                vs: document.getElementById("def-vs"),
                n: document.getElementById("def-n"),
                cao: document.getElementById("def-cao"),
                ing: document.getElementById("def-ing"),
            };

            const retInputs = {
                nombre: document.getElementById("ret-nombre"),
                p: document.getElementById("ret-p"),
                vs: document.getElementById("ret-vs"),
                n: document.getElementById("ret-n"),
                cao: document.getElementById("ret-cao"),
                ing: document.getElementById("ret-ing"),
            };

            function sincronizarModoDefensor() {
                const esDirecto = defModo.value === "DIRECTO";
                if (esDirecto) {
                    defInputs.p.value = "0.00";
                    defInputs.vs.value = "0.00";
                }
                defInputs.p.disabled = esDirecto;
                defInputs.vs.disabled = esDirecto;
                recalcularReemplazo();
            }

            defModo.addEventListener("change", sincronizarModoDefensor);

            defCargarAlt.addEventListener("change", function () {
                const alt = alternativasBD[this.value];
                if (!alt) return;
                const pVal = parseFloat(alt.p) || 0;
                defModo.value = pVal > 0 ? "ACTIVO" : "DIRECTO";
                defInputs.p.disabled = pVal <= 0;
                defInputs.vs.disabled = pVal <= 0;
                defInputs.nombre.value = alt.nombre;
                defInputs.p.value = alt.p;
                defInputs.vs.value = alt.vs;
                defInputs.n.value = alt.n;
                defInputs.cao.value = alt.cao;
                defInputs.ing.value = alt.ingresos;
                recalcularReemplazo();
            });

            retCargarAlt.addEventListener("change", function () {
                const alt = alternativasBD[this.value];
                if (!alt) return;
                retInputs.nombre.value = alt.nombre;
                retInputs.p.value = alt.p;
                retInputs.vs.value = alt.vs;
                retInputs.n.value = alt.n;
                retInputs.cao.value = alt.cao;
                retInputs.ing.value = alt.ingresos;
                reempTmar.value = alt.tmar;
                recalcularReemplazo();
            });

            function formatearVaConSigno(val) {
                const red = r2(val);
                if (red < 0) return `-$${Math.abs(red).toFixed(2)}`;
                return `+$${red.toFixed(2)}`;
            }

            function recalcularReemplazo() {
                const iPct = Math.max(0, parseFloat(reempTmar.value) || 0);

                const pDef = Math.max(0, parseFloat(defInputs.p.value) || 0);
                const vsDef = Math.max(0, parseFloat(defInputs.vs.value) || 0);
                const nDef = Math.max(1, Math.min(50, parseInt(defInputs.n.value, 10) || 1));
                const caoDef = Math.max(0, parseFloat(defInputs.cao.value) || 0);
                const ingDef = Math.max(0, parseFloat(defInputs.ing.value) || 0);

                const pRet = Math.max(0, parseFloat(retInputs.p.value) || 0);
                const vsRet = Math.max(0, parseFloat(retInputs.vs.value) || 0);
                const nRet = Math.max(1, Math.min(50, parseInt(retInputs.n.value, 10) || 1));
                const caoRet = Math.max(0, parseFloat(retInputs.cao.value) || 0);
                const ingRet = Math.max(0, parseFloat(retInputs.ing.value) || 0);

                const fDef = factoresEq(iPct, nDef);
                const fRet = factoresEq(iPct, nRet);

                const vadExacto = -pDef * fDef.ap + vsDef * fDef.af - caoDef + ingDef;
                const varExacto = -pRet * fRet.ap + vsRet * fRet.af - caoRet + ingRet;

                const reemplazar = varExacto > vadExacto + 1e-9;
                const dif = r2(reemplazar ? varExacto - vadExacto : vadExacto - varExacto);

                const vadEl = document.getElementById("reemp-vad-val");
                const varEl = document.getElementById("reemp-var-val");
                const difEl = document.getElementById("reemp-dif-val");
                const difSub = document.getElementById("reemp-dif-sub");
                const facDefEl = document.getElementById("reemp-fac-def");
                const facRetEl = document.getElementById("reemp-fac-ret");
                const badgeAccion = document.getElementById("reemp-badge-accion");
                const dictamenTexto = document.getElementById("reemp-dictamen-texto");

                vadEl.textContent = formatearVaConSigno(vadExacto);
                vadEl.className = `mt-1 text-2xl font-semibold tabular-nums sm:text-3xl ${r2(vadExacto) < 0 ? "text-peligro" : "text-exito"}`;

                varEl.textContent = formatearVaConSigno(varExacto);
                varEl.className = `mt-1 text-2xl font-semibold tabular-nums sm:text-3xl ${r2(varExacto) < 0 ? "text-peligro" : "text-exito"}`;

                difEl.textContent = `$${dif.toFixed(2)} / año`;
                difSub.textContent = reemplazar
                    ? "Ahorro o beneficio adicional a favor del Retador"
                    : "Ahorro o ventaja anual a favor del Defensor";

                facDefEl.textContent = `(A/P, i, ${nDef}) = ${fDef.ap.toFixed(6)} · (A/F) = ${fDef.af.toFixed(6)}`;
                facRetEl.textContent = `(A/P, i, ${nRet}) = ${fRet.ap.toFixed(6)} · (A/F) = ${fRet.af.toFixed(6)}`;

                if (reemplazar) {
                    badgeAccion.textContent = "REEMPLAZAR AHORA";
                    badgeAccion.className = "inline-flex items-center gap-1.5 rounded-full bg-aqua px-3 py-1 text-xs font-semibold text-azul-900";
                    dictamenTexto.textContent = `REEMPLAZAR AHORA: El Retador genera un ahorro/beneficio anual equivalente de $${dif.toFixed(2)} frente al Defensor.`;
                } else {
                    badgeAccion.textContent = "CONSERVAR DEFENSOR";
                    badgeAccion.className = "inline-flex items-center gap-1.5 rounded-full bg-blanco/15 px-3 py-1 text-xs font-semibold text-blanco";
                    dictamenTexto.textContent = `CONSERVAR DEFENSOR: Mantener la opción actual resulta más económico por $${dif.toFixed(2)} anuales.`;
                }
            }

            document.querySelectorAll(".reemp-input").forEach((inp) => {
                inp.addEventListener("keydown", function (e) {
                    if (e.key === "-" || e.key === "e" || e.key === "E") e.preventDefault();
                });
                inp.addEventListener("input", recalcularReemplazo);
            });

            if (defModo.value === "DIRECTO") {
                defInputs.p.disabled = true;
                defInputs.vs.disabled = true;
            }

            // =================================================================
            // PANEL 2: VIDA ECONÓMICA DEL ACTIVO (k*) Y CURVA SVG
            // =================================================================
            const vidaP0 = document.getElementById("vida-p0");
            const vidaTmar = document.getElementById("vida-tmar");
            const vidaHorizonte = document.getElementById("vida-horizonte");
            const vidaCaoBase = document.getElementById("vida-cao-base");
            const vidaDepMercado = document.getElementById("vida-dep-mercado");
            const vidaCargarAlt = document.getElementById("vida-cargar-alt");
            const btnProyectar = document.getElementById("btn-proyectar-curva");
            const vidaTbody = document.getElementById("vida-tbody");
            const vidaSvg = document.getElementById("vida-svg-chart");

            function proyectarTablaDeterioro() {
                const p0 = Math.max(0, parseFloat(vidaP0.value) || 0);
                const cao1 = Math.max(0, parseFloat(vidaCaoBase.value) || 0);
                const nMax = Math.max(2, Math.min(25, parseInt(vidaHorizonte.value, 10) || 6));
                const tasaCaida = Math.max(0, Math.min(95, parseFloat(vidaDepMercado.value) || 22)) / 100.0;

                vidaTbody.innerHTML = "";
                for (let k = 1; k <= nMax; k++) {
                    const vsK = r2(p0 * Math.pow(1.0 - tasaCaida, k));
                    const caoK = r2(cao1 * (1.0 + 0.12 * Math.pow(k - 1, 1.35)));

                    const tr = document.createElement("tr");
                    tr.setAttribute("data-anio", String(k));
                    tr.innerHTML = `
                        <th scope="row" class="px-4 py-2.5 text-left font-semibold text-azul">
                            <span>Año ${k}</span>
                            <span class="vida-badge-optimo hidden items-center rounded-full bg-aqua px-2 py-0.5 text-[11px] font-semibold text-azul-900">Óptimo (k*)</span>
                        </th>
                        <td class="px-3 py-2">
                            <div class="campo-unidad">
                                <span>$</span>
                                <input type="number" min="0" step="0.01" value="${vsK.toFixed(2)}" data-anio="${k}" data-campo="vs" class="vida-fila-input campo campo-compacto text-right tabular-nums" />
                            </div>
                        </td>
                        <td class="px-3 py-2">
                            <div class="campo-unidad">
                                <span>$</span>
                                <input type="number" min="0" step="0.01" value="${caoK.toFixed(2)}" data-anio="${k}" data-campo="cao" class="vida-fila-input campo campo-compacto text-right tabular-nums" />
                            </div>
                        </td>
                        <td class="px-4 py-2.5 vida-cell-cr">$0.00</td>
                        <td class="px-4 py-2.5 vida-cell-cao-eq">$0.00</td>
                        <td class="px-4 py-2.5 pr-5 font-semibold text-azul vida-cell-caue">$0.00</td>
                    `;
                    vidaTbody.appendChild(tr);
                }

                recalcularVidaEconomica();
            }

            function renderizarCurvaSvg(filas, anioOptimo) {
                if (!vidaSvg || filas.length === 0) return;

                const W = 760;
                const H = 270;
                const padL = 70;
                const padR = 30;
                const padT = 28;
                const padB = 38;
                const plotW = W - padL - padR;
                const plotH = H - padT - padB;

                let maxY = 0;
                for (const f of filas) {
                    maxY = Math.max(maxY, f.caueExacto, f.crExacto, f.caoEqExacto);
                }
                if (maxY <= 0) maxY = 100;
                maxY *= 1.12;

                const xPos = (idx) =>
                    filas.length === 1
                        ? padL + plotW / 2
                        : padL + (idx / (filas.length - 1)) * plotW;
                const yPos = (val) => padT + plotH - Math.max(0, Math.min(1, val / maxY)) * plotH;

                let gridHtml = "";
                const pasosY = 4;
                for (let g = 0; g <= pasosY; g++) {
                    const valorG = (maxY / pasosY) * g;
                    const y = yPos(valorG);
                    gridHtml += `
                        <line x1="${padL}" y1="${y.toFixed(1)}" x2="${W - padR}" y2="${y.toFixed(1)}" stroke="#D7DBE2" stroke-dasharray="3 3" />
                        <text x="${padL - 8}" y="${(y + 4).toFixed(1)}" text-anchor="end" fill="#4A5275" font-size="11">$${Math.round(valorG)}</text>
                    `;
                }

                const ptsCaue = filas.map((f, idx) => `${xPos(idx).toFixed(1)},${yPos(f.caueExacto).toFixed(1)}`).join(" ");
                const ptsCr = filas.map((f, idx) => `${xPos(idx).toFixed(1)},${yPos(f.crExacto).toFixed(1)}`).join(" ");
                const ptsCao = filas.map((f, idx) => `${xPos(idx).toFixed(1)},${yPos(f.caoEqExacto).toFixed(1)}`).join(" ");

                let nodosHtml = "";
                filas.forEach((f, idx) => {
                    const cx = xPos(idx);
                    const cy = yPos(f.caueExacto);
                    const esOpt = f.anio === anioOptimo;

                    nodosHtml += `<text x="${cx.toFixed(1)}" y="${H - 12}" text-anchor="middle" fill="#1F2856" font-size="11" font-weight="${esOpt ? "700" : "400"}">k=${f.anio}</text>`;

                    if (esOpt) {
                        nodosHtml += `
                            <line x1="${cx.toFixed(1)}" y1="${padT}" x2="${cx.toFixed(1)}" y2="${H - padB}" stroke="#16B7A4" stroke-width="1.5" stroke-dasharray="4 3" />
                            <circle cx="${cx.toFixed(1)}" cy="${cy.toFixed(1)}" r="7" fill="#16B7A4" stroke="#1F2856" stroke-width="2" />
                            <text x="${cx.toFixed(1)}" y="${Math.max(16, cy - 12).toFixed(1)}" text-anchor="middle" fill="#1F2856" font-size="11" font-weight="700">k*=${f.anio} ($${r2(f.caueExacto).toFixed(2)})</text>
                        `;
                    } else {
                        nodosHtml += `<circle cx="${cx.toFixed(1)}" cy="${cy.toFixed(1)}" r="3.5" fill="#1F2856" />`;
                    }
                });

                vidaSvg.innerHTML = `
                    ${gridHtml}
                    <polyline fill="none" stroke="#4A5275" stroke-width="1.75" stroke-dasharray="5 4" points="${ptsCr}" />
                    <polyline fill="none" stroke="#109184" stroke-width="1.75" stroke-dasharray="5 4" points="${ptsCao}" />
                    <polyline fill="none" stroke="#1F2856" stroke-width="2.75" points="${ptsCaue}" />
                    ${nodosHtml}
                `;
            }

            function recalcularVidaEconomica() {
                const p0 = Math.max(0, parseFloat(vidaP0.value) || 0);
                const iPct = Math.max(0, parseFloat(vidaTmar.value) || 0);
                const i = iPct / 100.0;

                const rows = Array.from(vidaTbody.querySelectorAll("tr[data-anio]"));
                let vpCaoAcum = 0;
                let sumaCaoSinDesc = 0;
                let caueMinExacto = Infinity;
                let anioOptimo = null;
                const resultados = [];

                rows.forEach((tr, idx) => {
                    const k = idx + 1;
                    const vsInput = tr.querySelector('input[data-campo="vs"]');
                    const caoInput = tr.querySelector('input[data-campo="cao"]');
                    const vsK = Math.max(0, parseFloat(vsInput?.value) || 0);
                    const caoK = Math.max(0, parseFloat(caoInput?.value) || 0);

                    let crExacto = 0;
                    let caoEqExacto = 0;

                    if (i === 0) {
                        sumaCaoSinDesc += caoK;
                        crExacto = (p0 - vsK) / k;
                        caoEqExacto = sumaCaoSinDesc / k;
                    } else {
                        const pot = Math.pow(1.0 + i, k);
                        const den = pot - 1.0;
                        const ap = den > 0 ? (i * pot) / den : 0;
                        const af = den > 0 ? i / den : 0;

                        vpCaoAcum += caoK / pot;
                        crExacto = p0 * ap - vsK * af;
                        caoEqExacto = vpCaoAcum * ap;
                    }

                    const caueExacto = crExacto + caoEqExacto;
                    if (caueExacto < caueMinExacto - 1e-9) {
                        caueMinExacto = caueExacto;
                        anioOptimo = k;
                    }

                    resultados.push({ tr, anio: k, crExacto, caoEqExacto, caueExacto });
                });

                let filaOptima = null;
                for (const item of resultados) {
                    const esOpt = item.anio === anioOptimo;
                    if (esOpt) filaOptima = item;

                    item.tr.className = esOpt ? "bg-aqua-100/55 font-semibold" : "";
                    const badge = item.tr.querySelector(".vida-badge-optimo");
                    if (badge) {
                        badge.classList.toggle("hidden", !esOpt);
                        badge.classList.toggle("ml-2", esOpt);
                        badge.classList.toggle("inline-flex", esOpt);
                    }

                    const cellCr = item.tr.querySelector(".vida-cell-cr");
                    const cellCaoEq = item.tr.querySelector(".vida-cell-cao-eq");
                    const cellCaue = item.tr.querySelector(".vida-cell-caue");
                    if (cellCr) cellCr.textContent = `$${r2(item.crExacto).toFixed(2)}`;
                    if (cellCaoEq) cellCaoEq.textContent = `$${r2(item.caoEqExacto).toFixed(2)}`;
                    if (cellCaue) cellCaue.textContent = `$${r2(item.caueExacto).toFixed(2)}`;
                }

                document.getElementById("vida-optimo-anio").textContent = anioOptimo ? `Año ${anioOptimo}` : "—";
                document.getElementById("vida-optimo-caue").textContent = filaOptima ? `$${r2(filaOptima.caueExacto).toFixed(2)}` : "$0.00";
                document.getElementById("vida-optimo-cr").textContent = filaOptima ? `$${r2(filaOptima.crExacto).toFixed(2)}` : "$0.00";
                document.getElementById("vida-optimo-cao").textContent = filaOptima ? `$${r2(filaOptima.caoEqExacto).toFixed(2)}` : "$0.00";

                renderizarCurvaSvg(resultados, anioOptimo);
            }

            [vidaP0, vidaTmar].forEach((inp) => {
                inp.addEventListener("input", recalcularVidaEconomica);
            });

            vidaHorizonte.addEventListener("change", proyectarTablaDeterioro);
            btnProyectar.addEventListener("click", proyectarTablaDeterioro);

            vidaCargarAlt.addEventListener("change", function () {
                const alt = alternativasBD[this.value];
                if (!alt) return;
                vidaP0.value = alt.p;
                vidaTmar.value = alt.tmar;
                vidaCaoBase.value = alt.cao;
                vidaHorizonte.value = Math.max(6, Math.min(15, (parseInt(alt.n, 10) || 5) + 3));
                proyectarTablaDeterioro();
            });

            vidaTbody.addEventListener("input", function (e) {
                if (e.target.closest(".vida-fila-input")) {
                    recalcularVidaEconomica();
                }
            });

            // Renderizar la gráfica SVG inicial con los datos precargados del servidor
            recalcularVidaEconomica();
        });
    </script>
@endsection
