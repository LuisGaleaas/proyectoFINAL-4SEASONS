@extends('layouts.app')

@section('title', '4Seasons | Cuentas T')

@section('content')
    @php
        $normalizar = fn (string $texto) => \Illuminate\Support\Str::lower(trim(\Illuminate\Support\Str::ascii($texto)));

        $buscarNormalizado = $normalizar($buscar);
        $hayFiltros = $buscar !== '' || $tipo !== null;

        $coincide = fn ($cuenta) =>
            ($buscarNormalizado === '' || str_contains($normalizar($cuenta->cuenta), $buscarNormalizado))
            && (! $tipo || $cuenta->tipocuenta === $tipo);

        $visibles = $cuentas->filter($coincide)->count();

        $puedeEditar = auth()->check() && in_array(auth()->user()->role->value, ['admin', 'contador']);
        $rutaIndice = $puedeEditar ? route('admin.cuentas.index') : route('public.cuentas.index');
    @endphp

    <div class="mx-auto max-w-6xl px-4 pt-6 pb-24 sm:px-6 lg:px-8">

        <div class="mt-4 flex flex-wrap items-end justify-between gap-x-8 gap-y-5 border-b border-linea pb-8">
            <div class="min-w-0 max-w-2xl">
                <h1 class="text-3xl leading-tight font-semibold tracking-[-0.02em] text-azul sm:text-4xl">
                    Cuentas T
                </h1>
                <p class="mt-2 text-[15px] leading-relaxed text-tinta-suave">
                    Catálogo de cuentas contables de 4Seasons ({{ $cuentas->count() }} {{ $cuentas->count() === 1 ? 'cuenta' : 'cuentas' }}).
                </p>
            </div>

            @if ($puedeEditar)
                <div class="flex flex-wrap gap-3">
                    <button type="button" id="btn-importar" class="btn btn-secundario"
                            aria-controls="panel-importar"
                            aria-expanded="{{ $errors->has('archivo') ? 'true' : 'false' }}">
                        <x-icono nombre="subir" class="size-5" />
                        Importar cuentas
                    </button>

                    <a href="{{ route('admin.cuentas.create') }}" class="btn btn-primario">
                        <x-icono nombre="mas" class="size-5" />
                        Nueva cuenta
                    </a>
                </div>
            @endif
        </div>

        @if ($puedeEditar)
            {{-- Importación masiva desde el formato Excel o CSV --}}
            <section id="panel-importar" aria-labelledby="titulo-importar"
                     class="mt-6 rounded-marca border border-linea bg-blanco p-5 sm:p-6"
                     @unless ($errors->has('archivo')) hidden @endunless>
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="min-w-0 max-w-2xl">
                        <h2 id="titulo-importar" class="text-lg font-semibold text-azul">Importar cuentas desde Excel o CSV</h2>
                        <p class="mt-1 text-[15px] leading-relaxed text-tinta-suave">
                            Descarga el formato, llena una cuenta por fila y súbelo. Si el código ya existe la cuenta se
                            actualiza; si no, se crea. Si alguna fila tiene errores no se guarda ninguna.
                        </p>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <a href="{{ route('admin.cuentas.formato', 'xlsx') }}" class="btn btn-secundario btn-chico">
                            <x-icono nombre="flecha-abajo" class="size-4" />
                            Formato Excel
                        </a>
                        <a href="{{ route('admin.cuentas.formato', 'csv') }}" class="btn btn-secundario btn-chico">
                            <x-icono nombre="flecha-abajo" class="size-4" />
                            Formato CSV
                        </a>
                    </div>
                </div>

                <div class="mt-5 overflow-x-auto rounded-marca-sm border border-linea">
                    <table class="w-full min-w-[36rem] border-collapse text-left text-sm">
                        <caption class="sr-only">Columnas del formato de importación</caption>
                        <thead class="border-b border-linea bg-neutro/50 text-tinta-suave">
                            <tr>
                                <th scope="col" class="px-4 py-2.5 font-medium">Columna</th>
                                <th scope="col" class="px-4 py-2.5 font-medium">Valores aceptados</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-linea">
                            <tr>
                                <th scope="row" class="px-4 py-2.5 font-medium text-azul">Código</th>
                                <td class="px-4 py-2.5 text-tinta-suave">Obligatorio, único, hasta 50 caracteres. Ej. 1101</td>
                            </tr>
                            <tr>
                                <th scope="row" class="px-4 py-2.5 font-medium text-azul">Nombre de cuenta</th>
                                <td class="px-4 py-2.5 text-tinta-suave">Obligatorio, hasta 150 caracteres</td>
                            </tr>
                            <tr>
                                <th scope="row" class="px-4 py-2.5 font-medium text-azul">Tipo de cuenta</th>
                                <td class="px-4 py-2.5 text-tinta-suave">{{ implode(', ', \App\Enums\TipoCuenta::valores()) }}</td>
                            </tr>
                            <tr>
                                <th scope="row" class="px-4 py-2.5 font-medium text-azul">Naturaleza de cuenta</th>
                                <td class="px-4 py-2.5 text-tinta-suave">{{ implode(' o ', \App\Models\Cuenta::TIPOS_SALDO) }}</td>
                            </tr>
                            <tr>
                                <th scope="row" class="px-4 py-2.5 font-medium text-azul">Saldo Inicial</th>
                                <td class="px-4 py-2.5 text-tinta-suave">Número mayor o igual a 0. Si se deja vacío se toma 0.00</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                @if ($errors->has('archivo'))
                    <div role="alert" class="aviso mt-5 bg-peligro-100 text-peligro">
                        <x-icono nombre="alerta" class="mt-0.5 size-5 shrink-0" />
                        <div class="min-w-0">
                            <p class="font-medium">No se importó ninguna cuenta. Corrige el archivo y vuelve a subirlo:</p>
                            <ul class="mt-1.5 list-disc space-y-1 pl-5 text-sm">
                                @foreach ($errors->get('archivo') as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.cuentas.importar') }}" enctype="multipart/form-data"
                      id="form-importar" class="mt-5">
                    @csrf

                    <input type="file"
                           id="archivo"
                           name="archivo"
                           required
                           accept=".xlsx,.csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/csv"
                           @error('archivo') aria-invalid="true" @enderror
                           class="peer sr-only" />
                    <label for="archivo"
                           class="flex min-h-20 w-full cursor-pointer items-center gap-4 rounded-marca border border-dashed {{ $errors->has('archivo') ? 'border-peligro' : 'border-azul/35' }} bg-neutro/50 px-5 py-4 text-azul transition-[border-color,background-color] duration-150 hover:border-aqua-600 hover:bg-aqua-100/40 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-3 peer-focus-visible:outline-azul">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-marca-sm bg-blanco text-aqua-600">
                            <x-icono nombre="subir" class="size-5" />
                        </span>
                        <span id="archivo-nombre" class="min-w-0 flex-1 truncate text-[15px] font-medium"
                              data-vacio="Haz clic aquí para elegir el archivo .xlsx o .csv">
                            Haz clic aquí para elegir el archivo .xlsx o .csv
                        </span>
                        <span class="hidden shrink-0 text-sm font-medium text-tinta-suave underline decoration-aqua decoration-2 underline-offset-4 sm:inline">
                            Examinar
                        </span>
                    </label>

                    <div class="mt-4 flex flex-wrap justify-end gap-3">
                        <button type="button" id="btn-cancelar-importar" class="btn btn-fantasma">
                            Cancelar
                        </button>
                        <button type="submit" id="btn-enviar-importar" class="btn btn-primario">
                            <x-icono nombre="subir" class="size-5" />
                            Importar cuentas
                        </button>
                    </div>
                </form>
            </section>
        @endif

        @if (session('status'))
            <div role="status" class="aviso mt-6 bg-exito-100 font-medium text-exito">
                <x-icono nombre="check" class="mt-0.5 size-5" />
                <p>{{ session('status') }}</p>
            </div>
        @endif

        @if (session('error'))
            <div role="alert" class="aviso mt-6 bg-peligro-100 font-medium text-peligro">
                <x-icono nombre="alerta" class="mt-0.5 size-5" />
                <p>{{ session('error') }}</p>
            </div>
        @endif

        @if ($cuentas->isNotEmpty())
            {{-- Filtros: nombre y tipo de cuenta --}}
            <form method="GET" action="{{ $rutaIndice }}" role="search" id="filtros-cuentas"
                  class="mt-8 flex flex-col gap-3 sm:flex-row sm:items-end">
                <div class="min-w-0 flex-1">
                    <label for="buscar" class="etiqueta">Buscar por nombre</label>
                    <input type="search" id="buscar" name="buscar" maxlength="150"
                           placeholder="Ej. Efectivo, Proveedores, Ventas"
                           value="{{ $buscar }}"
                           autocomplete="off"
                           aria-controls="tabla-cuentas"
                           class="campo" />
                </div>

                <div class="sm:w-64">
                    <label for="tipo" class="etiqueta">Tipo de cuenta</label>
                    <select id="tipo" name="tipo" aria-controls="tabla-cuentas" class="campo">
                        <option value="" @selected(! $tipo)>Todos los tipos</option>
                        @foreach (\App\Enums\TipoCuenta::cases() as $opcion)
                            <option value="{{ $opcion->value }}" @selected($tipo === $opcion)>{{ $opcion->value }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex gap-3">
                    <button type="submit" id="btn-buscar" class="btn btn-primario">
                        Buscar
                    </button>

                    <a href="{{ $rutaIndice }}" id="btn-limpiar" class="btn btn-secundario"
                       @unless ($hayFiltros) hidden @endunless>
                        <x-icono nombre="cerrar" class="size-4" />
                        Limpiar
                    </a>
                </div>
            </form>

            <p id="resumen-filtro" role="status" aria-live="polite" class="mt-4 text-sm text-tinta-suave"
               @unless ($hayFiltros) hidden @endunless>
                {{ $visibles }} {{ $visibles === 1 ? 'resultado' : 'resultados' }}
            </p>
        @endif

        <div class="{{ $cuentas->isNotEmpty() ? 'mt-6' : 'mt-8' }} overflow-x-auto rounded-marca border border-linea bg-blanco">
            <table id="tabla-cuentas" class="w-full min-w-[56rem] border-collapse text-left text-[15px]">
                <thead class="border-b border-linea text-sm text-tinta-suave">
                    <tr>
                        <th scope="col" class="px-5 py-3.5 font-medium">Código</th>
                        <th scope="col" class="px-5 py-3.5 font-medium">Cuenta</th>
                        <th scope="col" class="px-5 py-3.5 font-medium">Tipo</th>
                        <th scope="col" class="px-5 py-3.5 font-medium">Naturaleza</th>
                        <th scope="col" class="px-5 py-3.5 text-right font-medium">Saldo</th>
                        <th scope="col" class="px-5 py-3.5 text-right font-medium"><span class="sr-only">Acciones</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-linea">
                    @forelse ($cuentas as $cuenta)
                        @php
                            $rutaDetalle = $puedeEditar ? route('admin.cuentas.show', $cuenta) : route('public.cuentas.show', $cuenta);
                        @endphp
                        <tr class="fila-cuenta align-top transition-[background-color] duration-150 hover:bg-neutro/60"
                            data-nombre="{{ $normalizar($cuenta->cuenta) }}"
                            data-tipo="{{ $cuenta->tipocuenta->value }}"
                            @unless ($coincide($cuenta)) hidden @endunless>
                            <td class="px-5 py-4 tabular-nums text-tinta-suave">{{ $cuenta->codigo }}</td>
                            <th scope="row" class="px-5 py-4 font-semibold text-azul">
                                <a href="{{ $rutaDetalle }}" class="hover:underline">{{ $cuenta->cuenta }}</a>
                            </th>
                            <td class="px-5 py-4 text-tinta-suave">
                                {{ $cuenta->tipocuenta->value }}
                            </td>
                            <td class="px-5 py-4 text-tinta-suave">{{ $cuenta->tiposaldo }}</td>
                            <td class="px-5 py-4 text-right tabular-nums">${{ number_format((float) $cuenta->saldo, 2) }}</td>
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ $rutaDetalle }}" class="btn btn-secundario btn-chico">
                                        <x-icono nombre="archivo" class="size-4" />
                                        Ver cuenta T
                                    </a>

                                    @if ($puedeEditar)
                                        <a href="{{ route('admin.cuentas.edit', $cuenta) }}" class="btn btn-secundario btn-chico">
                                            <x-icono nombre="lapiz" class="size-4" />
                                            Editar
                                        </a>

                                        @if ($cuenta->detalles_count > 0)
                                            <button type="button" disabled
                                                    title="Tiene {{ $cuenta->detalles_count }} movimientos en partidas"
                                                    class="btn btn-peligro btn-chico">
                                                <x-icono nombre="basura" class="size-4" />
                                                Eliminar
                                            </button>
                                        @else
                                            <form method="POST" action="{{ route('admin.cuentas.destroy', $cuenta) }}"
                                                  onsubmit="return confirm('¿Eliminar la cuenta {{ $cuenta->codigo }}? Esta acción no se puede deshacer.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-peligro btn-chico">
                                                    <x-icono nombre="basura" class="size-4" />
                                                    Eliminar
                                                </button>
                                            </form>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center">
                                <p class="text-tinta-suave">No hay cuentas registradas todavía.</p>
                                @if ($puedeEditar)
                                    <a href="{{ route('admin.cuentas.create') }}" class="btn btn-secundario mt-4">
                                        <x-icono nombre="mas" class="size-4" />
                                        Nueva cuenta
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @endforelse

                    @if ($cuentas->isNotEmpty())
                        {{-- Se muestra cuando los filtros no dejan ninguna cuenta visible. --}}
                        <tr id="fila-sin-resultados" @if ($visibles > 0) hidden @endif>
                            <td colspan="6" class="px-5 py-12 text-center">
                                <p class="text-tinta-suave">No se encontraron cuentas con los filtros aplicados.</p>
                                <a href="{{ $rutaIndice }}" id="btn-limpiar-vacio" class="btn btn-secundario mt-4">
                                    <x-icono nombre="cerrar" class="size-4" />
                                    Limpiar filtros
                                </a>
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>

    @if ($cuentas->isNotEmpty())
        <script src="{{ asset('js/admin/contables/cuentas.js') }}" defer></script>
    @endif

    @if ($puedeEditar)
        <script src="{{ asset('js/admin/contables/cuentas-importar.js') }}" defer></script>
    @endif
@endsection