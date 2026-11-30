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
        @if ($puedeEditar)
            <a href="{{ route('admin.index') }}" class="btn btn-fantasma btn-chico -ml-3">
                <x-icono nombre="flecha-izq" class="size-4" />
                Volver al panel
            </a>
        @else
            <a href="{{ route('inicio') }}" class="btn btn-fantasma btn-chico -ml-3">
                <x-icono nombre="flecha-izq" class="size-4" />
                Volver al inicio
            </a>
        @endif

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
                <a href="{{ route('admin.cuentas.create') }}" class="btn btn-primario">
                    <x-icono nombre="mas" class="size-5" />
                    Nueva cuenta
                </a>
            @endif
        </div>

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
        <script>
            document.addEventListener("DOMContentLoaded", function () {
                const form = document.getElementById("filtros-cuentas");
                const campoBuscar = document.getElementById("buscar");
                const campoTipo = document.getElementById("tipo");
                const btnBuscar = document.getElementById("btn-buscar");
                const btnLimpiar = document.getElementById("btn-limpiar");
                const btnLimpiarVacio = document.getElementById("btn-limpiar-vacio");
                const resumen = document.getElementById("resumen-filtro");
                const sinResultados = document.getElementById("fila-sin-resultados");
                const filas = Array.from(document.querySelectorAll("#tabla-cuentas .fila-cuenta"));

                btnBuscar.hidden = true;

                function normalizar(texto) {
                    return texto.normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase().trim();
                }

                function filtrar() {
                    const texto = normalizar(campoBuscar.value);
                    const tipo = campoTipo.value;
                    let visibles = 0;

                    filas.forEach(function (fila) {
                        const coincideNombre = texto === "" || fila.dataset.nombre.includes(texto);
                        const coincideTipo = tipo === "" || fila.dataset.tipo === tipo;
                        const mostrar = coincideNombre && coincideTipo;

                        fila.hidden = !mostrar;
                        if (mostrar) visibles++;
                    });

                    const hayFiltros = texto !== "" || tipo !== "";

                    sinResultados.hidden = visibles > 0;
                    btnLimpiar.hidden = !hayFiltros;
                    resumen.hidden = !hayFiltros;

                    let mensaje = visibles + (visibles === 1 ? " resultado" : " resultados");
                    if (campoBuscar.value.trim() !== "") mensaje += " para «" + campoBuscar.value.trim() + "»";
                    if (tipo !== "") mensaje += " en " + tipo;
                    resumen.textContent = mensaje + ".";

                    const url = new URL(window.location.href);
                    campoBuscar.value.trim() !== "" ? url.searchParams.set("buscar", campoBuscar.value.trim()) : url.searchParams.delete("buscar");
                    tipo !== "" ? url.searchParams.set("tipo", tipo) : url.searchParams.delete("tipo");
                    window.history.replaceState(null, "", url);
                }

                function limpiar(e) {
                    e.preventDefault();
                    campoBuscar.value = "";
                    campoTipo.value = "";
                    filtrar();
                    campoBuscar.focus();
                }

                campoBuscar.addEventListener("input", filtrar);
                campoTipo.addEventListener("change", filtrar);
                btnLimpiar.addEventListener("click", limpiar);
                btnLimpiarVacio.addEventListener("click", limpiar);

                form.addEventListener("submit", function (e) {
                    e.preventDefault();
                    filtrar();
                });

                filtrar();
            });
        </script>
    @endif
@endsection