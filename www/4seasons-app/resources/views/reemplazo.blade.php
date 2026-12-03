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
         data-solo-lectura="@guest true @else false @endguest"
         data-alternativas='@json($alternativasJson)'>

        {{-- encabezado --}}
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
                @if (auth()->check() && auth()->user()->role === \App\Enums\UserRole::ADMIN)
                    <a href="{{ url('/admin') }}" class="btn btn-secundario">
                        Panel admin
                        <x-icono nombre="flecha-der" class="size-4" />
                    </a>
                @endif
            </div>
        </div>

        {{-- comparador defensor vs retador --}}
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
                               @guest disabled @endguest
                               class="reemp-input campo campo-compacto font-semibold tabular-nums" />
                        <span>%</span>
                    </div>
                </div>
            </div>

            {{-- dictamen --}}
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

            {{-- indicadores vad y var --}}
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

            {{-- formularios defensor y retador --}}
            <div class="grid gap-6 lg:grid-cols-2">
                {{-- defensor (solo lectura: línea base oficial Alternativa 1) --}}
                <fieldset disabled class="rounded-marca-lg border border-linea bg-blanco/80 p-6">
                    <legend class="float-left flex w-full flex-wrap items-center justify-between gap-2 text-lg font-semibold text-azul">
                        <span>Defensor (situación actual / activo en uso)</span>
                        <span class="inline-flex items-center rounded-full bg-neutro px-2.5 py-0.5 text-xs font-medium text-tinta-suave">
                            Solo lectura · Línea base verificada
                        </span>
                    </legend>
                    <p class="clear-left pt-1 text-xs text-tinta-suave">
                        VAD = -P(A/P, i, n) + VS(A/F, i, n) - CAO + Ingresos
                    </p>

                    <div class="mt-5 space-y-4">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="def-modo" class="etiqueta text-sm">Modalidad del Defensor</label>
                                <select id="def-modo" class="campo campo-compacto">
                                    <option value="DIRECTO" @selected(($defensor_inicial['modo'] ?? 'DIRECTO') === 'DIRECTO')>Gasto directo / Tercerización (P = $0)</option>
                                    <option value="ACTIVO" @selected(($defensor_inicial['modo'] ?? 'DIRECTO') === 'ACTIVO')>Activo propio existente en uso</option>
                                </select>
                            </div>

                            <div>
                                <label for="def-cargar-alt" class="etiqueta text-sm">Alternativa base cargada</label>
                                <select id="def-cargar-alt" class="campo campo-compacto">
                                    <option value="">Escenario manual / Status quo</option>
                                    @foreach ($alternativas as $altOpt)
                                        <option value="{{ $altOpt->id }}" @selected(($defensor_inicial['alternativa_id'] ?? null) === $altOpt->id)>
                                            {{ $altOpt->nombre }}
                                        </option>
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
                                <label for="def-p" class="etiqueta text-sm">Valor comercial actual</label>
                                <div class="campo-unidad">
                                    <span>$</span>
                                    <input type="number" id="def-p" min="0" step="0.01"
                                           value="{{ number_format((float) $defensor_inicial['p'], 2, '.', '') }}"
                                           class="reemp-input campo campo-compacto tabular-nums" />
                                </div>
                            </div>

                            <div>
                                <label for="def-vs" class="etiqueta text-sm">Salvamento final estimado</label>
                                <div class="campo-unidad">
                                    <span>$</span>
                                    <input type="number" id="def-vs" min="0" step="0.01"
                                           value="{{ number_format((float) $defensor_inicial['vs'], 2, '.', '') }}"
                                           class="reemp-input campo campo-compacto tabular-nums" />
                                </div>
                            </div>

                            <div>
                                <label for="def-n" class="etiqueta text-sm">Vida útil restante</label>
                                <div class="campo-unidad">
                                    <input type="number" id="def-n" min="1" max="50"
                                           value="{{ $defensor_inicial['n'] }}"
                                           class="reemp-input campo campo-compacto tabular-nums" />
                                    <span>años</span>
                                </div>
                            </div>

                            <div>
                                <label for="def-cao" class="etiqueta text-sm">Costo anual de operación (CAO)</label>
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

                {{-- retador --}}
                <fieldset @guest disabled @endguest class="rounded-marca-lg border-2 border-aqua/60 bg-blanco p-6">
                    <legend class="float-left w-full text-lg font-semibold text-azul">
                        Retador (nueva alternativa propuesta)
                    </legend>
                    <p class="clear-left pt-1 text-xs text-tinta-suave">
                        VAR = -I₀(A/P, i, n) + VS(A/F, i, n) - CAO + Ingresos
                    </p>

                    <div class="mt-5 space-y-4">
                        <div>
                            <label for="ret-cargar-alt" class="etiqueta text-sm">Cargar datos de alternativa registrada en 4Seasons</label>
                            <select id="ret-cargar-alt" class="campo campo-compacto">
                                <option value="">Edición personalizada</option>
                                @foreach ($alternativas as $altOpt)
                                    <option value="{{ $altOpt->id }}" @selected(($retador_inicial['alternativa_id'] ?? null) === $altOpt->id)>
                                        {{ $altOpt->nombre }} (Inversión: ${{ number_format((float) $altOpt->inversion_inicial, 2) }})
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
                                <label for="ret-p" class="etiqueta text-sm">Inversión inicial</label>
                                <div class="campo-unidad">
                                    <span>$</span>
                                    <input type="number" id="ret-p" min="0" step="0.01"
                                           value="{{ number_format((float) $retador_inicial['p'], 2, '.', '') }}"
                                           class="reemp-input campo campo-compacto tabular-nums" />
                                </div>
                            </div>

                            <div>
                                <label for="ret-vs" class="etiqueta text-sm">Valor de salvamento final</label>
                                <div class="campo-unidad">
                                    <span>$</span>
                                    <input type="number" id="ret-vs" min="0" step="0.01"
                                           value="{{ number_format((float) $retador_inicial['vs'], 2, '.', '') }}"
                                           class="reemp-input campo campo-compacto tabular-nums" />
                                </div>
                            </div>

                            <div>
                                <label for="ret-n" class="etiqueta text-sm">Vida útil estimada</label>
                                <div class="campo-unidad">
                                    <input type="number" id="ret-n" min="1" max="50"
                                           value="{{ $retador_inicial['n'] }}"
                                           class="reemp-input campo campo-compacto tabular-nums" />
                                    <span>años</span>
                                </div>
                            </div>

                            <div>
                                <label for="ret-cao" class="etiqueta text-sm">Costo operativo anual (CAO)</label>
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

        {{-- calculadora vida economica --}}
        <section aria-labelledby="titulo-panel-vida" class="mt-16 space-y-6 border-t border-linea pt-12">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div class="max-w-3xl">
                    <h2 id="titulo-panel-vida" class="text-2xl font-semibold text-azul">
                        2. Calculadora de vida económica óptima del activo (k*)
                    </h2>
                    <p class="mt-1 text-sm text-tinta-suave">
                        Determina el horizonte exacto de retiro <strong class="font-medium text-azul">k*</strong> que minimiza el Costo Anual Uniforme Equivalente total:
                        <code class="rounded bg-blanco px-1.5 py-0.5 text-xs font-semibold text-azul">CAUE<sub>k</sub> = P<sub>0</sub>(A/P, i, k) - VS<sub>k</sub>(A/F, i, k) + [Σ CAO<sub>t</sub>(P/F, i, t)](A/P, i, k)</code>.
                    </p>
                </div>

                <div class="w-full sm:w-64">
                    <label for="vida-cargar-alt" class="etiqueta text-sm">Precargar activo registrado</label>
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

            {{-- parametros deterioro --}}
            <fieldset @guest disabled @endguest class="rounded-marca-lg border border-linea bg-blanco p-5 sm:p-6">
                <legend class="float-left w-full text-base font-semibold text-azul">Parámetros del activo y proyección de deterioro</legend>
                <p class="clear-left pt-1 text-xs text-tinta-suave">
                    Ajusta los parámetros globales para proyectar la serie o edita manualmente año por año el valor de mercado (VS<sub>k</sub>) y el costo anual de operación y mantenimiento (CAO<sub>k</sub>) en la tabla inferior.
                </p>

                <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-6">
                    <div>
                        <label for="vida-p0" class="etiqueta text-xs">Costo inicial (P<sub>0</sub>)</label>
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
                        <label for="vida-horizonte" class="etiqueta text-xs">Horizonte máximo (N)</label>
                        <div class="campo-unidad">
                            <input type="number" id="vida-horizonte" min="2" max="25"
                                   value="{{ $horizonte_vida_inicial }}"
                                   class="campo campo-compacto tabular-nums" />
                            <span>años</span>
                        </div>
                    </div>

                    <div>
                        <label for="vida-cao-base" class="etiqueta text-xs">Costo operativo Año 1</label>
                        <div class="campo-unidad">
                            <span>$</span>
                            <input type="number" id="vida-cao-base" min="0" step="0.01"
                                   value="{{ number_format((float) $cao_base_vida_inicial, 2, '.', '') }}"
                                   class="campo campo-compacto tabular-nums" />
                        </div>
                    </div>

                    <div>
                        <label for="vida-dep-mercado" class="etiqueta text-xs">Caída anual de salvamento</label>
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

            {{-- indicadores vida economica --}}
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
                    <dt class="text-sm text-tinta-suave">Recuperación de capital CR(k*)</dt>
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

            {{-- grafica caue --}}
            <div class="rounded-marca-lg border border-linea bg-blanco p-5 sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h3 class="text-base font-semibold text-azul">Curva de costo anual uniforme equivalente (CAUE<sub>k</sub>)</h3>
                        <p class="text-xs text-tinta-suave">Interacción entre la caída del costo de capital y el incremento del mantenimiento acumulado.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-4 text-xs font-medium text-tinta-suave">
                        <span class="inline-flex items-center gap-1.5">
                            <span class="inline-block h-2.5 w-2.5 rounded-full bg-azul"></span> CAUE<sub>k</sub> total
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="inline-block h-0.5 w-4 bg-tinta-suave"></span> Recuperación de capital CR(k)
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="inline-block h-0.5 w-4 bg-aqua-600"></span> CAO equivalente (k)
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

            {{-- tabla vida economica --}}
            <div class="overflow-x-auto rounded-marca-lg border border-linea bg-blanco">
                <table class="w-full min-w-[54rem] border-collapse text-right text-sm tabular-nums">
                    <thead class="border-b border-linea bg-neutro text-xs text-tinta-suave">
                        <tr>
                            <th scope="col" class="px-4 py-3 text-left font-medium">Año (k)</th>
                            <th scope="col" class="w-44 px-3 py-3 font-medium">Valor de mercado VS<sub>k</sub> ($)</th>
                            <th scope="col" class="w-44 px-3 py-3 font-medium">Costo de operación CAO<sub>k</sub> ($)</th>
                            <th scope="col" class="px-4 py-3 font-medium">Recuperación de capital CR(k)</th>
                            <th scope="col" class="px-4 py-3 font-medium">CAO equivalente anual</th>
                            <th scope="col" class="px-4 py-3 pr-5 font-semibold text-azul">CAUE<sub>k</sub> total</th>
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
                                               @guest disabled @endguest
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
                                               @guest disabled @endguest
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

    <script src="{{ asset('js/reemplazo.js') }}" defer></script>
@endsection