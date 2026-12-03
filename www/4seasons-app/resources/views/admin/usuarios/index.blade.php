@extends('layouts.app')

@section('title', '4Seasons | Gestión de usuarios')

@section('content')
    <div class="mx-auto max-w-6xl px-4 pt-6 pb-24 sm:px-6 lg:px-8">
        <div class="flex flex-wrap items-end justify-between gap-x-8 gap-y-5 border-b border-linea pb-8">
            <div class="min-w-0">
                <a href="{{ route('admin.index') }}" class="btn btn-fantasma btn-chico -ml-3">
                    <x-icono nombre="flecha-izq" class="size-4" />
                    Volver al panel
                </a>
                <h1 class="mt-3 text-3xl leading-tight font-semibold tracking-[-0.02em] text-azul sm:text-4xl">
                    Gestión de usuarios
                </h1>
                <p class="mt-2 text-[15px] text-tinta-suave">
                    Administración de cuentas de acceso y roles del sistema.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('admin.usuarios.create') }}" class="btn btn-primario">
                    <x-icono nombre="mas" class="size-5" />
                    Nuevo usuario
                </a>
            </div>
        </div>

        @if (session('status'))
            <div role="status" class="aviso mt-6 bg-exito-100 font-medium text-exito">
                <x-icono nombre="check" class="mt-0.5 size-5" />
                <p>{{ session('status') }}</p>
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" class="aviso mt-6 bg-peligro-100 text-peligro">
                <x-icono nombre="alerta" class="mt-0.5 size-5" />
                <ul class="list-disc space-y-1 pl-4">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="mt-8 overflow-x-auto rounded-marca border border-linea bg-blanco">
            <table class="w-full min-w-[44rem] border-collapse text-left text-[15px]">
                <thead class="border-b border-linea text-sm text-tinta-suave">
                    <tr>
                        <th scope="col" class="px-5 py-3.5 font-medium">Nombre</th>
                        <th scope="col" class="px-5 py-3.5 font-medium">Correo electrónico</th>
                        <th scope="col" class="px-5 py-3.5 font-medium">Rol asignado</th>
                        <th scope="col" class="px-5 py-3.5 font-medium">Registro</th>
                        <th scope="col" class="px-5 py-3.5 text-right font-medium"><span class="sr-only">Acciones</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-linea">
                    @forelse ($usuarios as $usr)
                        <tr class="align-middle transition-[background-color] duration-150 hover:bg-neutro/60">
                            <th scope="row" class="px-5 py-4 font-semibold text-azul">
                                {{ $usr->name }}
                                @if ($usr->id === auth()->id())
                                    <span class="ml-2 inline-flex items-center rounded-full bg-aqua-100 px-2.5 py-0.5 text-xs font-medium text-azul">
                                        Tu cuenta
                                    </span>
                                @endif
                            </th>
                            <td class="px-5 py-4 text-tinta-suave">{{ $usr->email }}</td>
                            <td class="px-5 py-4">
                                <span class="inline-flex items-center rounded-full bg-neutro px-3 py-1 text-xs font-medium text-azul">
                                    {{ $usr->role->label() }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-sm text-tinta-suave tabular-nums">
                                {{ $usr->created_at?->format('d/m/Y') ?? '—' }}
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('admin.usuarios.edit', $usr) }}" class="btn btn-secundario btn-chico">
                                        <x-icono nombre="lapiz" class="size-4" />
                                        Editar
                                    </a>
                                    @if ($usr->id !== auth()->id())
                                        <form method="POST" action="{{ route('admin.usuarios.destroy', $usr) }}"
                                              onsubmit="return confirm('¿Eliminar este usuario permanentemente?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-peligro btn-chico">
                                                <x-icono nombre="basura" class="size-4" />
                                                Eliminar
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-12 text-center text-tinta-suave">
                                No hay usuarios registrados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
