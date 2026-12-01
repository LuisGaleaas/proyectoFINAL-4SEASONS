@extends('layouts.app')

@section('title', '4Seasons | Partida #' . $partida->asiento)

@section('content')
    @php
        $detalles = $partida->detalles->sortBy(fn ($d) => (float) $d->cargo > 0 ? 0 : 1);
        $diferencia = abs($partida->total_cargo - $partida->total_abono);

        $puedeEditar = auth()->check() && in_array(auth()->user()->role->value, ['admin', 'contador']);
        $rutaVolverPartidas = $puedeEditar ? route('admin.partidas.index') : route('public.partidas.index');
    @endphp

    <div class="mx-auto max-w-5xl px-4 pt-6 pb-24 sm:px-6 lg:px-8">
        <a href="{{ $rutaVolverPartidas }}" class="btn btn-fantasma btn-chico -ml-3">
            <x-icono nombre="flecha-izq" class="size-4" />
            Volver a partidas
        </a>

        <div class="mt-4 flex flex-wrap items-end justify-between gap-x-8 gap-y-5 border-b border-linea pb-8">
            <div class="min-w-0 max-w-2xl">
                <h1 class="text-3xl leading-tight font-semibold tracking-[-0.02em] text-azul sm:text-4xl">
                    Partida #{{ $partida->asiento }}
                </h1>
                <p class="mt-2 text-[15px] leading-relaxed text-tinta-suave">
                    {{ $partida->concepto }}
                </p>
            </div>

            @if ($puedeEditar)
                <div class="flex flex-wrap gap-3">
                    <a href="{{ route('admin.partidas.edit', $partida) }}" class="btn btn-primario">
                        <x-icono nombre="lapiz" class="size-5" />
                        Editar partida
                    </a>

                    <form method="POST" action="{{ route('admin.partidas.destroy', $partida) }}"
                          onsubmit="return confirm('¿Eliminar la partida #{{ $partida->asiento }} y todos sus movimientos? Esta acción no se puede deshacer.');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-peligro">
                            <x-icono nombre="basura" class="size-5" />
                            Eliminar
                        </button>
                    </form>
                </div>
            @endif
        </div>

        @if (session('status'))
            <div role="status" class="aviso mt-6 bg-exito-100 font-medium text-exito">
                <x-icono nombre="check" class="mt-0.5 size-5" />
                <p>{{ session('status') }}</p>
            </div>
        @endif

        @unless ($partida->esta_cuadrada)
            <div role="alert" class="aviso mt-6 bg-peligro-100 text-peligro">
                <x-icono nombre="alerta" class="mt-0.5 size-5" />
                <p>
                    Esta partida está descuadrada: hay una diferencia de ${{ number_format($diferencia, 2) }} entre cargos y abonos.
                    @if ($puedeEditar)
                        <a href="{{ route('admin.partidas.edit', $partida) }}" class="font-medium underline">Corregir movimientos</a>
                    @endif
                </p>
            </div>
        @endunless


        <section aria-labelledby="titulo-datos" class="mt-8">
            <h2 id="titulo-datos" class="sr-only">Datos de la partida</h2>

            <dl class="grid gap-x-5 gap-y-6 rounded-marca-lg border border-linea bg-blanco p-6 sm:grid-cols-2 sm:p-8">
                <div>
                    <dt class="text-sm text-tinta-suave">Fecha</dt>
                    <dd class="mt-1 text-[15px] font-medium text-azul tabular-nums">{{ $partida->fecha->format('d/m/Y') }}</dd>
                </div>

                <div>
                    <dt class="text-sm text-tinta-suave">Número de asiento</dt>
                    <dd class="mt-1 text-[15px] font-medium text-azul tabular-nums">#{{ $partida->asiento }}</dd>
                </div>

                <div class="sm:col-span-2">
                    <dt class="text-sm text-tinta-suave">Concepto</dt>
                    <dd class="mt-1 text-[15px] leading-relaxed text-azul">{{ $partida->concepto }}</dd>
                </div>

                <div class="border-t border-linea pt-6 sm:col-span-2 sm:grid sm:grid-cols-2 sm:gap-x-5">
                    <div>
                        <dt class="text-sm text-tinta-suave">Tipo de documento</dt>
                        <dd class="mt-1 text-[15px] font-medium text-azul">{{ $partida->tipodocumento->value }}</dd>
                    </div>

                    <div class="mt-6 sm:mt-0">
                        <dt class="text-sm text-tinta-suave">Número de documento</dt>
                        <dd class="mt-1 text-[15px] font-medium text-azul">{{ $partida->numerodocumento }}</dd>
                    </div>
                </div>

                <div class="border-t border-linea pt-6 sm:col-span-2 sm:grid sm:grid-cols-2 sm:gap-x-5">
                    <div>
                        <dt class="text-sm text-tinta-suave">Registrada por</dt>
                        <dd class="mt-1 text-[15px] text-azul">{{ $partida->usuario?->name ?? 'Sin usuario' }}</dd>
                    </div>

                    <div class="mt-6 sm:mt-0">
                        <dt class="text-sm text-tinta-suave">Última modificación</dt>
                        <dd class="mt-1 text-[15px] text-azul tabular-nums">
                            {{ $partida->updated_at?->format('d/m/Y H:i') ?? '—' }}
                        </dd>
                    </div>
                </div>
            </dl>
        </section>


        <section aria-labelledby="titulo-movimientos" class="mt-10 border-t border-linea pt-10">
            <div class="max-w-2xl">
                <h2 id="titulo-movimientos" class="text-xl font-semibold text-azul">Movimientos</h2>
                <p class="mt-2 text-[15px] leading-relaxed text-tinta-suave">
                    {{ $detalles->count() }} {{ $detalles->count() === 1 ? 'movimiento' : 'movimientos' }} en esta partida.
                </p>
            </div>

            <div class="mt-6 overflow-x-auto rounded-marca-lg border border-linea bg-blanco">
                <table class="w-full min-w-[40rem] border-collapse text-left text-[15px]">
                    <thead class="border-b border-linea text-sm text-tinta-suave">
                        <tr>
                            <th scope="col" class="w-28 px-5 py-3 font-medium">Código</th>
                            <th scope="col" class="px-5 py-3 font-medium">Cuenta</th>
                            <th scope="col" class="w-40 px-5 py-3 text-right font-medium">Cargo</th>
                            <th scope="col" class="w-40 px-5 py-3 text-right font-medium">Abono</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-linea">
                        @forelse ($detalles as $detalle)
                            <tr>
                                <td class="px-5 py-3 tabular-nums text-tinta-suave">{{ $detalle->cuenta?->codigo }}</td>
                                <td class="px-5 py-3 {{ (float) $detalle->cargo > 0 ? '' : 'pl-10' }}">{{ $detalle->cuenta?->cuenta ?? 'Cuenta eliminada' }}</td>
                                <td class="px-5 py-3 text-right tabular-nums">
                                    {{ (float) $detalle->cargo > 0 ? '$' . number_format((float) $detalle->cargo, 2) : '' }}
                                </td>
                                <td class="px-5 py-3 text-right tabular-nums">
                                    {{ (float) $detalle->abono > 0 ? '$' . number_format((float) $detalle->abono, 2) : '' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-8 text-center text-tinta-suave">
                                    Esta partida no tiene movimientos registrados.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="border-t border-linea bg-neutro/60">
                        <tr>
                            <th scope="row" colspan="2" class="px-5 py-3 text-right font-medium text-tinta-suave">
                                
                            </th>
                            <td class="px-5 py-3 text-right font-semibold text-azul tabular-nums">${{ number_format($partida->total_cargo, 2) }}</td>
                            <td class="px-5 py-3 text-right font-semibold text-azul tabular-nums">${{ number_format($partida->total_abono, 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </section>
    </div>
@endsection