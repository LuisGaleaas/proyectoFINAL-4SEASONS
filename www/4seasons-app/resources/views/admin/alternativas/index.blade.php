@extends('layouts.app')

@section('title', '4Seasons | Alternativas de inversión')

@section('content')
    <div class="mx-auto max-w-6xl px-4 pt-6 pb-24 sm:px-6 lg:px-8">
        <div class="flex flex-wrap items-end justify-between gap-x-8 gap-y-5 border-b border-linea pb-8">
            <div class="min-w-0">
                <h1 class="text-3xl leading-tight font-semibold tracking-[-0.02em] text-azul sm:text-4xl">
                    Alternativas de inversión
                </h1>
                <p class="mt-2 text-[15px] text-tinta-suave">
                    Crea, edita o elimina alternativas, costos por concepto, varianzas y evidencias documentales.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('dashboard') }}" class="btn btn-secundario">
                    Ver tablero
                    <x-icono nombre="flecha-der" class="size-4" />
                </a>
                <a href="{{ route('admin.alternativas.create') }}" class="btn btn-primario">
                    <x-icono nombre="mas" class="size-5" />
                    Nueva alternativa
                </a>
            </div>
        </div>

        @if (session('status'))
            <div role="status" class="aviso mt-6 bg-exito-100 font-medium text-exito">
                <x-icono nombre="check" class="mt-0.5 size-5" />
                <p>{{ session('status') }}</p>
            </div>
        @endif

        <div class="mt-8 overflow-x-auto rounded-marca border border-linea bg-blanco">
            <table class="w-full min-w-[56rem] border-collapse text-left text-[15px]">
                <thead class="border-b border-linea text-sm text-tinta-suave">
                    <tr>
                        <th scope="col" class="px-5 py-3.5 font-medium">Alternativa</th>
                        <th scope="col" class="px-5 py-3.5 text-right font-medium">Inversión</th>
                        <th scope="col" class="px-5 py-3.5 text-right font-medium">Ingreso o ahorro</th>
                        <th scope="col" class="px-5 py-3.5 text-right font-medium">Costo anual</th>
                        <th scope="col" class="px-5 py-3.5 text-right font-medium">Vida útil</th>
                        <th scope="col" class="px-5 py-3.5 text-right font-medium">TMAR</th>
                        <th scope="col" class="px-5 py-3.5 font-medium">Auditoría</th>
                        <th scope="col" class="px-5 py-3.5 text-right font-medium"><span class="sr-only">Acciones</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-linea">
                    @forelse ($alternativas as $alt)
                        <tr class="align-top transition-[background-color] duration-150 hover:bg-neutro/60">
                            <th scope="row" class="px-5 py-4 font-semibold text-azul">{{ $alt->nombre }}</th>
                            <td class="px-5 py-4 text-right tabular-nums">${{ number_format((float) $alt->inversion_inicial, 2) }}</td>
                            <td class="px-5 py-4 text-right tabular-nums">${{ number_format((float) $alt->ingreso_anual, 2) }}</td>
                            <td class="px-5 py-4 text-right tabular-nums">${{ number_format((float) $alt->costo_operativo_anual, 2) }}</td>
                            <td class="px-5 py-4 text-right tabular-nums">{{ $alt->vida_util_anios }} años</td>
                            <td class="px-5 py-4 text-right tabular-nums">{{ number_format((float) $alt->tasa_tmar, 2) }}%</td>
                            <td class="px-5 py-4 text-sm text-tinta-suave">
                                <ul class="space-y-0.5 tabular-nums">
                                    <li>{{ $alt->costos_count }} costos</li>
                                    <li>{{ $alt->fuentes_datos_count }} fuentes</li>
                                    <li>{{ $alt->evidencias_count }} archivos</li>
                                </ul>
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('admin.alternativas.edit', $alt) }}" class="btn btn-secundario btn-chico">
                                        <x-icono nombre="lapiz" class="size-4" />
                                        Editar
                                    </a>
                                    <form method="POST" action="{{ route('admin.alternativas.destroy', $alt) }}"
                                          onsubmit="return confirm('¿Eliminar esta alternativa y todos sus costos, fuentes y evidencias?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-peligro btn-chico">
                                            <x-icono nombre="basura" class="size-4" />
                                            Eliminar
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-12 text-center">
                                <p class="text-tinta-suave">No hay alternativas de inversión registradas todavía.</p>
                                <a href="{{ route('admin.alternativas.create') }}" class="btn btn-secundario mt-4">
                                    <x-icono nombre="mas" class="size-4" />
                                    Nueva alternativa
                                </a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
